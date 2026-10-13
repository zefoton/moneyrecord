# AGENTS.md — Money Record

Laravel 12 / PHP 8.2 / Blade personal-finance SaaS. MySQL is **MariaDB 11**, async
work runs through Redis (a `queue` and a `scheduler` container), nginx fronts
everything on **port 9797**. Not a monorepo: one app in `app/`, everything wired
in `routes/web.php` and `bootstrap/app.php`.

User-facing docs are in `README.md` (Indonesian). Code comments are English.

## Never run PHPUnit or `php artisan test` directly

```bash
./test.sh                          # whole suite (safe entry point)
./test.sh tests/Feature/RouteIntegrityTest.php
./test.sh --filter=DebtBalanceRulesTest
```

`RefreshDatabase` runs `migrate:fresh`. `docker-compose.yml` injects
`DB_CONNECTION=mysql` into the php container and Laravel's `.env` loader beats
PHPUnit's `<env>` values, so a direct run resolves the real MySQL connection and
**wipes the production database**. This already happened once
(commit `cd569f5`). `./test.sh` clears the cached config first and forces
`APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory:`.

That `<env>`-loses-to-`.env` trap is not just about the database. `test.sh`
also pins `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`
and an empty `TURNSTILE_SECRET_KEY` through `-e` (OS env, which *does* beat
`.env`). Without them the suite ran against the app's real Redis: rate-limiter
hits survived between runs so login tests started returning 429 from attempts
made minutes earlier, and sessions leaked across tests. `phpunit.xml` already
asks for `array` and is silently ignored. `TURNSTILE_SECRET_KEY=` lets
`TurnstileService` fall back to "not configured, allow", so a test can actually
POST `/login` without calling Cloudflare.

`tests/TestCase.php` refuses to boot if `bootstrap/cache/config.php` exists or
the resolved connection is not in-memory SQLite — so after `./optimise.sh`,
tests fail loudly until you `./restart.sh`. Don't "fix" that guard.

## Commands

```bash
./start.sh          # build + up -d, wait for HTTP, migrate
./restart.sh        # dev: restart + optimize:clear
./optimise.sh       # prod ONLY: caches config/routes/views/events, then
                    # rebuilds php and restarts nginx. Cached config hides
                    # your edits in dev.
./status.sh         # container status, HTTP probe, last 50 log lines
./stop.sh
./backup.sh         # dump DB to backups/ — run before any bulk data change
./restore.sh backups/moneyrecord_<stamp>.sql
```

`./optimise.sh` restarts nginx on purpose: recreating the php container gives
it a new IP and nginx resolves `fastcgi_pass` once at startup, so skipping it
returns 502 on every page.

Pint ships as a dev dependency but there is no `pint.json` and `pint --test`
already fails on many committed files. Don't treat it as a gate; don't
reformat unrelated files.

## Money invariants (the highest-risk code here)

All balance changes go through `BalanceService` — never write `asset->balance`
directly.

- Money is **integer cents**, never float.
- `toCents()` interprets input as a **full unit** (`50000` = Rp 50.000). This
  was a real 100x bug; `tests/Feature/TransactionBalanceTest.php` pins it.
- Every write takes `lockForUpdate()` on the asset row inside a DB transaction.
- Edit/delete **reverses the old effect first**, then applies the new one.
- **`TransactionController::validatePayload()` validates conditionally**: when
  `rows[]` is a non-empty array only the row fields are validated — the batch
  form posts `rows[0][type]`, `rows[0][amount]`, … with no top-level fields. A
  previous version always required top-level `type/date/amount/asset_id`, so
  every batch save in production bounced with "The type field is required."
  (no test covered it). Both paths are pinned in
  `TransactionBalanceTest::batch_post_*`.

Debt/receivable sign convention is inverted — check the table in `README.md` and
`DebtService` before touching it: creating a *piutang* (they owe you)
**decreases** the asset balance; creating a *hutang* (you owe them)
**increases** it.

`app/Support/Money.php` is display-only formatting (Indonesian `Rp 1.234.567`).

## Auth and the superadmin

Roles are the enum `App\Models\UserRole` (`user` < `admin` < `superadmin`),
with a `level()` weight so "at least admin" is a comparison.

The superadmin (owner) account can never be deleted, suspended, demoted, or
role-changed through the UI — `UserController.php` enforces it and the rule is
deliberate (losing it locks everyone out of `/admin` permanently). The only way
in or out is:

```bash
docker compose exec -T php php artisan moneyrecord:make-superadmin \
    email@domain.com --name="Nama" --password='PASSWORD'
```

It creates the account if absent, otherwise only resets the password. `--name`
is ignored for an existing account. No passwords live in the repo — don't
commit one.

### Modul 2 — threatening accounts from the panel (FASE 3)

All of it lives in `app/Http/Controllers/Admin/UserController.php` and
`resources/views/admin/users.blade.php`, guarded by suite-tested rules:

- **Blocking is two mutually exclusive concepts.** *Suspend* is temporary
  (`is_suspended` + `suspension_reason` + optional `suspended_until`, set by
  any admin on a regular user); *ban* is permanent (`banned_at` +
  `banned_reason`, superadmin-only and always wins — `isSuspended()` returns
  false for a banned user, and a banned user cannot then be suspended until
  unbanned). `isBlocked()` is the superset every guard checks.
- **An indefinite suspension (no `suspended_until`) never auto-releases.**
  `releaseExpiredSuspension()` returns early when `suspended_until === null` —
  only a filled, past `until` clears itself (at login and in
  `RevokeStaleSessions`). This was a real bug: an admin-suspended account
  silently became live on its next request.
- **Destructive panel actions are superadmin-only**: delete, ban, unban,
  impersonate, password reset, and granting/revoking admin via
  `updateRole`. Staff admins may suspend (`suspend`) and force-logout
  (`forceLogout`/`users.logout`) regular users only — never another admin.
  Nobody may act on the owner account (its password is CLI-only) and nothing
  can target your own account (self-action guard).
- **Suspend/ban/reset/delete each purge the target's `sessions` rows**
  (no FK, must be explicit) so blocking takes effect on the next request and a
  password reset can't be exploited by a surviving old session. Act, then the
  target's live session dies — `a_suspended_user_is_logged_out_and_locked_out`
  pins this.
- **Delete is two-step forever**: `confirm` must equal the exact username,
  enforced server-side (`UserController::destroy`) AND in the modal (the delete
  button stays disabled until the typed text matches). GDPR semantics: DB
  cascades drop assets/categories/transactions/debts/debt_payments/contacts/
  ai_chats/ai_settings/telegram_settings/budget_settings; `login_attempts`
  rows are deleted by identifier (username + email). The `user.deleted`
  `AdminAuditLog` row is written AFTER the delete with the identity in
  `old_values` — it is the only surviving trace, so don't remove it.
- **Impersonation is logged in as a regular user only** (target role `user`,
  not blocked). `impersonator_id` lives in the session; `RequireOnboarding`
  bypasses it; `POST /impersonate/stop` is registered OUTSIDE the `role:admin`
  route group (a 404 there would strand the admin) and hands the session back
  to the original superadmin, or logs out cleanly if that admin is gone.
  `last_login_at` is deliberately untouched by impersonation.
- **A blocked login shows the generic wrong-credentials message** — the stored
  reason is deliberately NOT shown at the login form (anti-enumeration: the
  block check runs before the password check, so printing the reason would
  confirm account existence). The reason reaches the real owner only through an
  already-active session, where `RevokeStaleSessions` displays `blockMessage()`.
- **A valid `request->validate()` payload omits absent optional keys** — the
  `until` field in `suspend()` must be read via `?? null`, not `$data['until']`.
- **`AiSetting`/`TelegramSetting` encrypt via `Attribute::make(set: ...)` — the
  set closure MUST return a scalar**, not `[encrypted]`. An array return makes
  Eloquent write the value to the numeric column `"0"` and every save fails
  ("no column named 0"). The scalar pattern is pinned by the AI settings/tests.

## Things an agent will not guess

- **Every route in `routes/web.php` needs a `->name()` and a unique verb+URI.**
  Laravel keys its route collection by that pair, so a duplicate silently
  replaces the earlier route and the page 404s with no error anywhere — that's
  how a public page once disappeared. `RouteIntegrityTest` parses the route file
  and fails on either mistake.
- **A Blade tag name can arrive split across its attributes**, and nothing on the
  server notices: `<d class="min-0"iv>`, `<t class="w-11"h>`, `<s class="x"pan>`,
  `<f class="inline"orm ...>`. The browser drops the unknown element, so the
  container just disappears; a split `<form>` turned every submit into a 405
  ("Permintaan tidak diizinkan"), and split `<th>` silently deleted the whole
  header row of the transaction PDF. `ViewMarkupTest` scans every view for split
  names, unbalanced tags, forms whose action no route can reach, and duplicate
  `id`s — run it before and after any bulk view edit.
- **A `200` response does not mean the page is right.** Every bug above shipped
  green. Audit rendered HTML (and the exported PDF's extracted text), not status
  codes.
- **`getElementById` returns the first match only.** The AI settings form and the
  AI chat drawer both used `id="ai-form"`, so on `/pengaturan/ai` the composer was
  wired to the settings form. Duplicate ids are legal HTML, so no linter flagged
  it; `ViewMarkupTest` does.
- **A form with `@method('PUT')` and no `action` is a landmine.** It submits to
  the current URL, which Laravel answers with 405. The asset/category/contact
  edit modals assign `.action` from inline `<script>`; that is deliberate, and
  `ViewMarkupTest` requires the id to actually be referenced in JS.
- **A bare `302` proves nothing.** Validation failures redirect to the same URL a
  success does. In an HTTP audit, follow the redirect and assert on the
  `alert-success` / `alert-error` flash, and assert exact balance deltas rather
  than just a status code.
- **`[hidden]` loses to any author `display` rule.** `.modal-backdrop { display:
  grid }` overrode the UA's `[hidden] { display: none }`, so every modal rendered
open and could not be dismissed. The served file is `public/css/app.css`;
   `resources/css/app.css` is a second copy that must be kept in sync.
- **The whole app is one dark design system now** (owner decision 07-10-2026, was
  admin-only before). Every layout — `app`, `guest`, `setup`, `admin` — and every
  standalone view (landing, help, legal) sets `data-theme="dark"` on `<html>`.
  The design lives in TWO layers: `public/css/app.css` is the base/light sheet
  (left alone on purpose), and `public/css/shadcn.css` is the dark conversion:
  Part A remaps tokens under `:root[data-theme="dark"]`, Part B/C correct the
  components where app.css hardcodes light values. **Never "fix" a dark bug in
  app.css** — add an override to shadcn.css, that's the contract. Tokens: page
  `#000`, elevated `#3B3B3B`, accent `#F97316`, text `#FFF`, muted `#9CA3AF`,
  border `#2A2A2A`, radius 8px for cards/inputs/badges, **buttons are fully
  rounded `999px`** (owner 07-10-2026), flat, orange lift only for modal/menu.
  `history-pdf.blade.php` has its own inline print styles and is meant to stay
  light — do not wire it into the dark theme. `@media print` in shadcn.css
  force-resets tokens to light so the printed PDF never turns black.
- **`nginx` serves `/css` and `/js` with `expires 1y` + `Cache-Control: public,
  immutable`, and Cloudflare honours it** (`cf-cache-status: HIT`). So a stable
  asset URL is frozen in browsers and on the edge for a year: a correct CSS fix
  can be on disk, served locally, and green in tests, yet still not reach users.
  Every css/js reference goes through `App\Support\AssetUrl::of()` (appends
  `?v=<mtime>`) — never bare `asset()`. `StaticAssetVersioningTest` enforces it.
  To check what users actually get, curl the *versioned public URL* and compare
  against disk; `curl` on localhost always shows your edit and proves nothing.
  The knock-on bug is worse than cosmetic: with stale CSS every
  `.modal-backdrop` covers the page, a click meant for one modal lands on the
  stacked asset-edit form (`@method('PUT')`, action set by JS), and
  `PUT /aset` — which does not exist — returns **405 "Permintaan tidak
  diizinkan"**. A routing error with no routing defect; check the CSS before
  you touch `routes/web.php`.
- **`docker compose logs nginx | grep "IP"` is the ground truth for "is it live
  yet?"**, and `docker compose logs php` shows what FPM actually served. A `405`
  in the nginx log with no matching line in `storage/logs/laravel-*.log` is not
  a missing route — it is a browser-side asset problem (see above).
- **Reproduce UI bugs in a real browser, not with `requests`.** Python replayed
  a `POST /aset` as `302` while Chrome got `405` on the same stack; Playwright
  against the public domain named the cause in one run. `npm i playwright &&
  npx playwright install --with-deps chromium` under `/tmp/opencode`.
- **CSP is nonce-based** (`SecurityHeaders` middleware). Every inline `<script>`
  in a Blade view needs `nonce="{{ ... }}"`; otherwise the browser blocks it and
  you get a silent console error, not a server one. A nonce can **never** enable
  an inline `onclick=`/`onchange=` attribute though — those are blocked outright,
  so they must become `data-on-change="submit"` / `data-on-change="navigate"`
  wired by `initOnChange()` in `public/js/app.js` (a role dropdown and the
  dashboard month filter both silently did nothing before this was caught).
  `SecurityHeadersTest::no_view_ships_an_inline_script_or_handler_the_csp_would_block`
  scans every view for both failure modes, recursively — `glob('**/*')` is *not*
  recursive in PHP and used to skip 9 views including the settings page.
- **AI output is sanitized on write *and* on render** (`MarkdownSanitizer` +
  HTMLPurifier). Changing either path alone reopens the XSS hole covered by
  `AiOutputSanitizerTest`.
- **`base_url` for AI providers goes through `BaseUrlGuard`** (anti-SSRF: HTTPS
  required for custom providers, link-local/metadata always rejected).
- **`TRUSTED_PROXIES` must be read with `getenv()`, not `env()`** in
  `bootstrap/app.php`. That callback runs before `LoadEnvironmentVariables` has
  parsed `.env`, so `env()` always falls back to the default. Symfony 6 dropped
  the `"*"` wildcard — list concrete IPs/CIDRs.
- Models use `HasUuids` (UUID v7). New models should too.
- **A brand-new account owes the setup wizard; admins do not.**
  `RequireOnboarding` (in the `web` group) bounces role `user` with a null
  `onboarding_completed_at` into `/setup`. Scope decision: only `user` runs it —
  an admin lands on their panel and the superadmin owner is purely
  administrative, so neither may be forced to create money data
  (`User::needsOnboarding()`). Order is the dependency order: asset → income
  *and* expense categories → optional first transaction → completion screen.
  Both paths (recording and skipping) show the completion screen before the
  dashboard.
  - Progress is **derived from real data** in `SetupProgress`, not a session
    counter, so a refresh is harmless and the UI cannot disagree with the
    guard. Each wizard screen also checks its own prerequisite and bounces
    backwards, so hand-typing `/setup/transaksi` cannot skip a step.
  - **The "skip" button must stay outside the transaction form.** A skip button
    with `type="submit"` inside it posts the transaction instead, silently
    saving a half-filled transaction.
  - Empty prefilled category rows are stripped *before* validating — the form
    tells people they may clear a row, so validating first would reject the
    blank input it just invited.
  - `UserFactory` sets `onboarding_completed_at => now()`, i.e. a factory user
    is an established account. Onboarding tests must pass `null` explicitly.
    Without that default, ~20 unrelated feature tests get redirected to the
    wizard and fail for no real reason.
- The DB holds imported legacy financial records that are **not in git** and not
  reproducible by `migrate`. `backups/` is gitignored. `./backup.sh` before any
  bulk data change; the legacy source DB `moneyrecord_legacy` is read-only.

## FASE 10 — owner feedback batch (2026-10-11)

One feedback ticket (Jon Tommy) shipped as a feature batch. The invariants below
are the ones an agent will get wrong:

- **Dark/light is now a REAL preference, not a hardcoded attribute.** Every
  page still renders `<html data-theme="dark">` by default; `partials/theme-head`
  (a NONCE'd inline script) flips it to `light` from `localStorage["mr-theme"]`
  BEFORE the CSS links so a light-mode user never flashes. `initTheme` in
  `public/js/app.js` wires every `[data-theme-toggle]` button (navbar user menu,
  admin topbar), persists the choice, and keeps `meta[name=color-scheme]` +
  `theme-color` honest. Never hardcode `data-theme="dark"` in a new standalone
  view — default dark + `@include('partials.theme-head')` in `<head>`, exactly
  like the four layouts and the landing/help/legal pages.
- **The navbar user menu**: `partials/header.blade.php` wraps the avatar in a
  `.user-menu` with `[data-user-menu-toggle]`; the panel holds Profil, a theme
  button (`[data-theme-toggle]`), and a logout POST. Opened/closed (plus
  outside-click/Escape) by `initUserMenu`. No inline handlers — CSP.
- **Fillers are now popup-only.** Transaksi, Riwayat and Analisis wrap their
  whole filter form in a card with `hidden` (unless a filter is active) and a
  `[data-filter-target="#…"]` button reveals it (`initFilterToggle`). The
  form/with `hidden` + not-showing-active state is the intended UX.
- **The Transaksi list is NOT a paginated dump any more.** `TransactionController::index`
  returns the **10 latest rows** (plain `->limit(10)->get()`, `$limited = true`)
  when no filter is active, with a "Lihat semua transaksi" button to Riwayat;
  any active filter falls back to `paginate(25)`. The view branches on
  `$limited` for its count/heading — `$rows->total()` does not exist on the
  limited Collection.
- **Category dropdown matches the transaction type.** The two optgroups carry
  `data-kat-group="income|expense"`; `initCategoryByType` (delegated, so cloned
  `rows[]` rows work) hides the group that does not match the chosen type and
  resets a now-invalid selection to "". It listens on `select[name="type"]` and
  `select[name$="[type]"]`, scoped per `.trx-row`/form — a naive per-form change
  listener misses template-cloned rows.
- **Chart types are server-rendered and switchable via `?chart=`** on every
  page that has charts (user dashboard, admin dashboard, admin analytics):
  `bar` (columns) / `line` / `area` / `pie`. `partials/chart-type-switch` is a
  row of GET links that keep all other query params (`bulan`, `periode`, `days`,
  …) via `array_merge(request()->except(['chart']), ['chart' => $val])`; the
  partial’s `$chart` must be passed in (`request('chart','bar')`). `partials/chart`
  is the render shim: it reads `$type` (falling back to `request('chart')`),
  so a caller that forgets to pass `type` still follows the URL.
- **SvgChart grew `line()` / `area()` / `pie()`** beside `bars()`/`columns()`
  and kept the CSP rule: no inline `style=` anywhere. Pie slices are circles
  with `stroke-dasharray` + a `vis-slice-N` class (palette `#10b981,#f59e0b,
  #3b82f6,#f97316,#8b5cf6,#ef4444,#06b6d4,#ec4899`, legend via `vis-pie-*`);
  the area fill is a `<defs>` linearGradient coloured by `.vis-stop-top/bot`
  (`stop-color` is CSS-safe). Charts stay deterministic SVG — see the Chart.js
  ban above.
- **The admin log viewer parses, it does not dump.** `AdminSystemController::parseLogEntries`
  turns the tail into timestamped entries (level, env, message + raw continuation
  lines for stacks/context); `sistem-log.blade.php` renders them as `<details>`
  cards (alert/critical/error/warning auto-open) with level-filter pills
  (counts from the current tail) and a `q` search. **The parser degrades to raw
  lines without a `[timestamp]` prefix** — `SystemToolsTest` writes
  `"local.INFO: sesuatu terjadi\n"` and expects it listed, so a strict parser
  that drops headerless lines breaks it.

## Tests

`tests/Feature/` holds the load-bearing suites — they encode incidents, not
just coverage: `TransactionBalanceTest`, `DebtBalanceRulesTest`,
`RouteIntegrityTest`, `ViewMarkupTest`, `AssetPickerModalTest`,
`SecurityHeadersTest`, `AiOutputSanitizerTest`, `BaseUrlGuardTest`,
`AdminAccessTest`, `SystemToolsTest`. Extend these rather than adding a
parallel file when you fix something in one of those areas.

PHPUnit 11: use attributes (`#[Test]`), not doc-comment metadata — doc-comment
metadata is already emitting deprecation warnings.

## Modul 6 — System/Dev panel (FASE 4)

All superadmin-only under `/admin/sistem` (routes `admin.sistem.*`), guarded
by `SystemToolsTest`. Everything destructive is audited via
`AdminAudit::record` + `SecurityLogger::fromRequest` and throttle-limited.

- **`Queue::failed()` does not exist on the sync driver** — tests resolve
  `QUEUE_CONNECTION=sync`, so the dashboard must read failed jobs with
  `app('queue.failer')->all()` instead of `Queue::failed()`.
- **Backups go through `BackupService`**, never raw shell-out in the controller:
  `createDump()` shells `mysqldump --result-file=<plain>` (a Symfony Process
  `run(['output' => ...])` is a TypeError — desktop Process::run takes a
  callback), then gzips with `gzopen`/`gzwrite` streams (not shell `gzip`),
  prunes local files to the retention setting, and optionally uploads to S3 via
  Flysystem (`league/flysystem-aws-s3-v3`). `backup:run` (hourly, gated by a
  `when()` that compares `Setting::get('backup.hour')` to `now()` — **never a DB
  query at console boot**, the scheduler container would die on
  "no such table: settings"), `log:purge` (`CleanupLogs`) at 03:30.
- **The panel's manual-backup button runs through PHP-FPM as `www-data`, not
  root** like `artisan backup:run` — so `backups/` must be group-writable by uid
  82 (`chown -R 82:82 backups` on the host, root-owned files are fine). A
  "failed" `backup.last_status` with a mysqldump deprecation warning in
  `last_error` is the symptom of a permission failure, not a broken dump.
- **nginx denies any URI ending in `.log`** (static-leak protection, deliberate
  — do not weaken it). That means the log-viewer route can never carry the
  suffix: URLs use the filename *without* `.log` and the controller re-appends
  it (`basename()` first, traversal-safe). A route that passes full names like
  `laravel-2026-10-09.log` will 404 in production yet stay green in tests.
- **Backup-config form fields are FLAT names (`backup_hour`, `backup_s3_secret`,
  …), storage keys are dotted (`backup.hour`, `backup.s3_secret`)**. A dotted
  *field* name makes Laravel's validator interpret it as a nested array, so a
  `required` rule cannot see the flat form input — that shipped as a
  ValidationException before the test caught it.
- **The S3 secret is stored with `is_secret=true`** via a direct
  `Setting::query()->firstOrNew(...)` write (`Setting::set` has no is_secret
  param). The form field always renders blank; an empty submitted value keeps
  the stored key ("keep old value" semantics). `Setting::group('backup')` masks
  it so the panel can never echo it.
- **Maintenance mode hands the owner a one-shot bypass URL** (the flash shows
  `url($secret)`, and `artisan down --secret` leaks nothing itself). Laravel's
  test client does not persist cookies between requests and encrypts
  `withCookies()` — to drive the bypass in a test you need
  `withUnencryptedCookies` with `MaintenanceModeBypassCookie::create($secret)->getValue()`.
- **CSP forbids inline `style=""`** (style-src has no unsafe-inline), so every
  layout-only attribute in the system views lives as a `.sys-*` class in
  `public/css/admin.css` (and its `resources/css/admin.css` sync copy). Same
  rule that made `[hidden]`/modal history bite: never fix a dark-mode bug in
  app.css — override in shadcn.css.
## FASE 8/9 — Visitor analytics & Modul 5 (analytics page)

- **Visitor tracking is server-side** (`TrackVisits`, appended last to the
  `web` group in `bootstrap/app.php`): one `visits` row per GET HTML 2xx
  response. No client JS, one extra INSERT per page. The whole module is a
  `try/catch` — a tracking bug must never 500 a page. Never take a page off
  GET 2xx HTML to "test analytics" in a unit — the middleware IS what you test.
- **What gets skipped** (`VisitService::shouldSkip`): non-GET, status ≥ 400,
  non-`text/html` content-type, `/admin*`, `/api`, static prefixes, `/up`,
  `/robots.txt`, `/sitemap.xml`, bot UAs (`Device::BOT_KEYWORDS` — note
  `curl`/`wget`/`python-requests` are classified bots on purpose), and the
  `visits.exclude_ips` list (plain IP or CIDR v4). Master toggle:
  `Setting::get('visits.enabled')`. All of it is pinned in
  `tests/Feature/VisitorAnalyticsTest.php`.
- **Privacy by design**: the raw IP never rests — `visits.ip_hash` is salted
  SHA-256 (`IpHash`, salt = `APP_KEY`); the visitor cookie `visit_sid` is a
  random UUID, HttpOnly + SameSite=Lax, minted once by the middleware and the
  only thing joining one anonymous visitor's views. Sessions are reconstructed
  from it with a 30-minute gap. No cookie-consent banner: this is first-party,
  pseudonymous server-side counting (1.10.9 noted the banner as optional).
- **Country is best-effort and off by default** (`visits.geo_enabled`). When
  on, `IpApiCountryResolver` (free ip-api.com) writes a 14-day cache keyed per
  hashed IP in `visit_geo_cache`; lookups never throw. Tests always keep it off
  so the suite is hermetic.
- **UTM first/last-touch lives in `user_attributions`** (one row per user,
  unique `user_id`). Only login/register with `utm_*` in the query write a
  row (`AttributionService::touch`, hooked in `AuthController`): first
  occurrence = first_touch forever, later logins update only `last_*`.
  Registration tests can't POST `/register` offline — the rule
  `email:rfc,dns` needs a live DNS lookup — so first-touch creation is
  exercised via HTTP login in the test suite. Don't "fix" the rule.
- **The admin page is `/admin/analitik`** (`admin.analitik.*`, `role:admin`;
  non-admin users get **404**, not 403 — same anti-enumeration as the rest of
  the panel). Settings save to the dotted `visits.*` group. Nav link lives in
  `layouts/admin.blade.php`.
- **Charts are server-rendered SVG** (`App\Support\SvgChart`): deterministic,
  print-friendly, CSP-safe (no inline `style="` anywhere — `bars()` had one
  `style="--w:…"` and was rewritten to SVG rects). Don't move this page to
  Chart.js/anything client-side without a reason. That's now a hard rule for
  the WHOLE app, not just analytics: the dashboard and the admin dashboard
  previously painted Chart.js canvases. Chart.js writes `canvas.style.width/
  height` on every responsive render, and the nonce-only style-src blocks that
  CSSOM mutation — every chart logged a CSP violation and (on the admin
  dashboard) the CDN SRI hash silently killed the charts. Both were migrated to
  `SvgChart::columns()`/`bars()` on 2026-10-11 and the Chart.js loader was
  removed from `public/js/app.js`. `SecurityHeadersTest` now fails if any
  `chart.umd.min.js` reference reappears. The `.vis-*` chart CSS lives in
  `app.css` (shared by the user dashboard and the admin analytics page), not
  `admin.css`.
- **Progress bars / sized elements are `data-width`**, a server-rendered
  integer matched by 101 attribute selectors `[data-width="0"]{width:0%}` …
  `[data-width="100"]{width:100%}` in app.css. Every view that feeds one must
  round: `data-width="{{ (int) round(...) }}"`. Writing `el.style.width` from
  JS looks like it should work but the CSP blocks the CSSOM set and the bar
  silently renders 0px wide (real bug, 2026-10-11). Same class of bug: the
  modal scroll-lock uses `body.modal-open { overflow: hidden }` toggled by
  `classList`, the AI chat textarea grows via CSS `field-sizing: content`, the
  category chips/swatches get their colour from server-rendered `cc-<hex>`
  classes (`#10b981,#f59e0b,#3b82f6,#f97316,#8b5cf6,#ef4444,#06b6d4,#ec4899`),
  the AI settings hint uses `.text-income/.text-warning/.text-expense`, and the
  article builder's "plain panel" look is `.section-block`. There must be no
  `el.style`/`setAttribute('style')` writes anywhere in JS; the only data colour
  pipeline left is the `data-*` JSON on rows.
- **`/up` is a plain route, not Laravel's health feature.** The framework's
  built-in health page ships a Tailwind-CDN template (fonts.bunny +
  `@tailwindcss/browser` + an inline `<style type="text/tailwindcss">`) that the
  nonce-only CSP blocks — it logged an inline-style violation and two blocked
  resource errors on every probe. `bootstrap/app.php` therefore defines no
  `health:` and `routes/web.php` serves `Route::get('/up', fn() => view('up'))`
  (a branded CSP-safe page).
- **`/sitemap.xml` is exempt from the CSP** (`SecurityHeaders.php` skips the
  header for that exact path). It's machine-read XML: a policy on it only makes
  Chrome's XML viewer log spurious "Applying inline style" violations. Keep all
  other headers.
- **Driver gotchas**: `HOUR(created_at)` is MySQL-only — the heatmap uses
  `strftime('%H')` for sqlite (the test suite), and the `information_schema`
  size query is skipped on sqlite on purpose.
- `tests/Feature/VisitorAnalyticsTest.php` (16 tests) + `SecurityHeadersTest`
  adminPageProvider includes `/admin/analitik`.
