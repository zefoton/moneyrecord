/**
 * Money Record — front-end runtime.
 *
 * Plain ES2020, no framework, no build step. Every handler is delegated from
 * document so pages can add markup without re-registering listeners.
 */
(function () {
    'use strict';

    const App = window.MoneyRecord = window.MoneyRecord || {};

    App.config = {
        csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',
        locale: 'id-ID',
    };

    // ---------------------------------------------------------------- helpers

    /** POST/PATCH/DELETE with CSRF header, JSON in, JSON out. */
    App.request = async function (url, options = {}) {
        const opts = {
            method: options.method || 'GET',
            headers: {
                'X-CSRF-TOKEN': App.config.csrf,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
        };

        if (options.body !== undefined) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(options.body);
        }

        try {
            const res = await fetch(url, opts);
            let data = null;
            try { data = await res.json(); } catch (_) { data = null; }

            return { ok: res.ok, status: res.status, data };
        } catch (_) {
            return { ok: false, status: 0, data: null };
        }
    };

    App.formatRupiah = function (value, withPrefix = true) {
        const n = Number(value) || 0;
        const formatted = Math.abs(n).toLocaleString('id-ID', { maximumFractionDigits: 0 });
        const sign = n < 0 ? '-' : '';
        return withPrefix ? sign + 'Rp ' + formatted : sign + formatted;
    };

    /** Safe text insertion. Never uses innerHTML with user data. */
    App.escape = function (str) {
        const d = document.createElement('div');
        d.textContent = str == null ? '' : String(str);
        return d.innerHTML;
    };

    App.debounce = function (fn, wait) {
        let t;
        return function (...args) {
            clearTimeout(t);
            t = setTimeout(() => fn.apply(this, args), wait);
        };
    };
    // ------------------------------------------------------------------ toast

    const ICONS = {
        success: 'fa-circle-check',
        error: 'fa-circle-exclamation',
        warning: 'fa-triangle-exclamation',
        info: 'fa-circle-info',
    };

    App.toast = function (message, type = 'info', ms = 5000) {
        const stack = document.getElementById('toast-stack');
        if (!stack) return;

        const el = document.createElement('div');
        el.className = 'toast toast-' + type;
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');

        const icon = document.createElement('i');
        icon.className = 'fa-solid ' + (ICONS[type] || ICONS.info);
        icon.setAttribute('aria-hidden', 'true');

        const text = document.createElement('div');
        text.textContent = message;   // textContent: never inject HTML here

        el.append(icon, text);
        stack.append(el);

        setTimeout(() => {
            el.classList.add('is-leaving');
            el.addEventListener('animationend', () => el.remove(), { once: true });
        }, ms);
    };

    // ------------------------------------------------------------------ modal

    let lastFocused = null;

    App.openModal = function (el) {
        if (!el) return;
        lastFocused = document.activeElement;
        el.hidden = false;
        document.body.classList.add('modal-open');
        el.querySelector('input, select, textarea, button')?.focus();
    };

    App.closeModal = function (el) {
        if (!el) return;
        el.hidden = true;
        if (!document.querySelector('.modal-backdrop:not([hidden])')) {
            document.body.classList.remove('modal-open');
        }
        lastFocused?.focus();
    };

    App.confirm = function (opts) {
        const { title, message, confirmText = 'Ya, lanjutkan', danger = false } = opts;
        const host = document.getElementById('modal-host');
        if (!host) return Promise.resolve(false);

        return new Promise((resolve) => {
            host.innerHTML = '';

            const backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop';

            const box = document.createElement('div');
            box.className = 'modal';
            box.setAttribute('role', 'dialog');
            box.setAttribute('aria-modal', 'true');

            box.innerHTML =
                '<div class="modal-head"><h2 class="font-semibold"></h2>' +
                '<button type="button" class="btn btn-ghost btn-icon btn-sm" data-cancel aria-label="Tutup">' +
                '<i class="fa-solid fa-xmark" aria-hidden="true"></i></button></div>' +
                '<div class="modal-body"><p class="text-muted"></p></div>' +
                '<div class="modal-foot">' +
                '<button type="button" class="btn btn-secondary" data-cancel>Batal</button>' +
                '<button type="button" class="btn ' + (danger ? 'btn-danger' : 'btn-primary') + '" data-ok></button>' +
                '</div>';

            box.querySelector('h2').textContent = title;
            box.querySelector('.modal-body p').textContent = message;
            box.querySelector('[data-ok]').textContent = confirmText;

            backdrop.append(box);
            host.append(backdrop);

            const done = (value) => {
                host.innerHTML = '';
                document.body.classList.remove('modal-open');
                resolve(value);
            };

            box.querySelectorAll('[data-cancel]').forEach((b) => b.addEventListener('click', () => done(false)));
            backdrop.addEventListener('click', (e) => { if (e.target === backdrop) done(false); });
            box.querySelector('[data-ok]').addEventListener('click', () => done(true));

            document.addEventListener('keydown', function esc(e) {
                if (e.key === 'Escape') { done(false); document.removeEventListener('keydown', esc); }
            });
        });
    };

    // -------------------------------------------------------------------- nav

    function initSidebar() {
        const getSidebar = () => document.getElementById('app-sidebar');
        const getOverlay = () => document.getElementById('sidebar-overlay');
        const getToggle = () => document.getElementById('sidebar-toggle');

        const open = () => {
            const sidebar = getSidebar();
            const overlay = getOverlay();
            const toggle = getToggle();
            sidebar?.classList.add('is-open');
            if (overlay) overlay.hidden = false;
            toggle?.setAttribute('aria-expanded', 'true');
            document.body.classList.add('modal-open');
        };

        const shut = () => {
            const sidebar = getSidebar();
            const overlay = getOverlay();
            const toggle = getToggle();
            sidebar?.classList.remove('is-open');
            if (overlay) overlay.hidden = true;
            toggle?.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('modal-open');
        };

        document.addEventListener('click', (e) => {
            if (e.target.closest('#sidebar-toggle, .header-burger')) {
                e.preventDefault();
                const sidebar = getSidebar();
                const isOpen = sidebar?.classList.contains('is-open');
                if (isOpen) { shut(); } else { open(); }
                return;
            }
            if (e.target.closest('#sidebar-close, .sidebar-close, #sidebar-overlay, .sidebar-overlay')) {
                e.preventDefault();
                shut();
                return;
            }
            if (e.target.closest('.sidebar-link, .admin-link') && window.innerWidth < 1024) {
                shut();
            }
        });

        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') shut(); });

        // Desktop: return to the docked state when crossing the breakpoint.
        const mq = window.matchMedia('(min-width: 1024px)');
        mq.addEventListener('change', (e) => { if (e.matches) shut(); });
    }

    function initModalTriggers() {
        document.addEventListener('click', (e) => {
            const opener = e.target.closest('[data-open-modal]');
            if (opener) {
                App.openModal(document.getElementById(opener.dataset.openModal));
                return;
            }

            // Bulk-toggle checkboxes inside a modal ("Pilih semua" / "Kosongkan").
            // Declared in markup as data-select-all="all|none|checked".
            const bulk = e.target.closest('[data-select-all]');
            if (bulk) {
                const scope = bulk.closest('.modal-backdrop') || document;
                const mode = bulk.dataset.selectAll;
                scope.querySelectorAll('[data-asset-checkbox], [data-bulk-checkbox]')
                    .forEach((box) => { box.checked = mode === 'none' ? false : true; });
                return;
            }

            const closer = e.target.closest('[data-close-modal]');
            if (closer) {
                App.closeModal(closer.closest('.modal-backdrop'));
                return;
            }

            const alertDismiss = e.target.closest('[data-dismiss="alert"]');
            if (alertDismiss) {
                alertDismiss.closest('.alert')?.remove();
                return;
            }

            // Click on the dimmed area closes the dialog.
            if (e.target.classList.contains('modal-backdrop')) {
                App.closeModal(e.target);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            document.querySelectorAll('.modal-backdrop:not([hidden])').forEach(App.closeModal);
        });
    }

    // ------------------------------------------------------------------ charts

    // Charts are server-rendered SVG (App\Support\SvgChart), so nothing here
    // paints a <canvas>. Chart.js' responsive resize writes canvas.style.*,
    // which the nonce-only style-src blocks (CSP violations for every chart).

    /**
     * CSP-safe replacement for inline onchange= handlers.
     *
     * The Content-Security-Policy is nonce-based, and a nonce only whitelists
     * <script> elements — it can never re-enable an on* attribute. Two selects
     * shipped with `onchange="this.form.submit()"` / `onchange="...location..."`,
     * so the admin role dropdown and the dashboard month filter did nothing at
     * all in a real browser while the server returned a perfectly healthy 200.
     * Declaring the intent as data-on-change keeps the behaviour out of the
     * markup and inside a script the CSP already trusts.
     */
    function initOnChange() {
        document.addEventListener('change', (e) => {
            const el = e.target.closest('[data-on-change]');
            if (!el) return;

            switch (el.dataset.onChange) {
                case 'submit':
                    if (el.form) el.form.submit();
                    break;
                case 'navigate': {
                    const prefix = el.dataset.navigateUrl || '';
                    window.location.href = prefix + encodeURIComponent(el.value);
                    break;
                }
            }
        });
    }

    // ----------------------------------------------------- data-width (removed)
    // Progress bars whose width depends on the record used to be written from
    // JS via CSSOM (el.style.width = ...). The nonce-only style-src DOES block
    // that — the bars wound up 0px wide and every render logged a CSP
    // violation. Width is now a server-rendered integer data-width matched by
    // attribute selectors in app.css ([data-width="NN"] { width: NN% }).

    // ----------------------------------------------------------------- theme

    /**
     * Dark/light switch (owner request). The server defaults every page to
     * data-theme="dark"; theme-head.blade.php flips it to "light" before paint
     * when localStorage says so. This wires up every [data-theme-toggle]
     * button (navbar user menu, admin topbar), persists the choice, and keeps
     * the icons/labels plus <meta name="color-scheme"> honest. No .style
     * writes: the meta swap is attribute-based and CSP-safe.
     */
    function applyTheme(theme) {
        const root = document.documentElement;
        const current = theme === 'light' ? 'light' : 'dark';
        root.dataset.theme = current;
        root.classList.toggle('dark', current === 'dark');
        try { localStorage.setItem('mr-theme', current); } catch (_) {}
        const colorScheme = document.querySelector('meta[name="color-scheme"]');
        if (colorScheme) colorScheme.setAttribute('content', current);
        const themeColor = document.querySelector('meta[name="theme-color"]');
        if (themeColor) themeColor.setAttribute('content', current === 'light' ? '#F5F7FB' : '#101113');

        // Update segmented pill buttons
        document.querySelectorAll('[data-theme-set]').forEach((btn) => {
            const isMatch = btn.dataset.themeSet === current;
            btn.classList.toggle('is-active', isMatch);
            btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
        });

        const next = current === 'dark' ? 'light' : 'dark';
        document.querySelectorAll('[data-theme-icon]').forEach((icon) => {
            icon.className = 'fa-solid ' + (next === 'light' ? 'fa-sun' : 'fa-moon');
        });
        document.querySelectorAll('[data-theme-label]').forEach((label) => {
            label.textContent = next === 'light' ? 'Terang' : 'Gelap';
        });
    }

    function initTheme() {
        document.addEventListener('click', (e) => {
            const setBtn = e.target.closest('[data-theme-set]');
            if (setBtn) {
                applyTheme(setBtn.dataset.themeSet);
                return;
            }
            const toggle = e.target.closest('[data-theme-toggle]');
            if (!toggle) return;
            const current = document.documentElement.dataset.theme || 'dark';
            applyTheme(current === 'dark' ? 'light' : 'dark');
        });
        const savedTheme = (() => { try { return localStorage.getItem('mr-theme'); } catch (_) { return null; } })(); applyTheme(savedTheme === 'light' ? 'light' : 'dark');
    }

    // ----------------------------------------------------------- user menu

    function initUserMenu() {
        document.addEventListener('click', (e) => {
            const toggle = e.target.closest('[data-user-menu-toggle]');
            if (toggle) {
                const menu = toggle.closest('.user-menu');
                if (!menu) return;
                const open = menu.classList.toggle('is-open');
                const panel = menu.querySelector('[data-user-menu-panel], .user-menu-panel');
                if (panel) panel.hidden = !open;
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                e.stopPropagation();
                return;
            }
            if (e.target.closest('[data-user-menu-panel], .user-menu-panel') && !e.target.closest('a, button[type="submit"]')) {
                return;
            }
            // Any click elsewhere closes the menu.
            document.querySelectorAll('.user-menu.is-open').forEach((menu) => {
                menu.classList.remove('is-open');
                const panel = menu.querySelector('[data-user-menu-panel], .user-menu-panel');
                if (panel) panel.hidden = true;
                menu.querySelector('[data-user-menu-toggle]')?.setAttribute('aria-expanded', 'false');
            });
        });
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            document.querySelectorAll('.user-menu.is-open').forEach((menu) => {
                menu.classList.remove('is-open');
                const panel = menu.querySelector('[data-user-menu-panel], .user-menu-panel');
                if (panel) panel.hidden = true;
                menu.querySelector('[data-user-menu-toggle]')?.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // --------------------------------------------------------- password toggle

    function initPasswordToggle() {
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-toggle-password]');
            if (!btn) return;
            const targetId = btn.dataset.togglePassword;
            const wrap = btn.closest('.input-group, .form-group') || btn.parentElement;
            const input = (targetId && document.getElementById(targetId))
                || wrap?.querySelector('input[type="password"], input[type="text"]');
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = 'fa-solid ' + (show ? 'fa-eye-slash' : 'fa-eye');
            }
        });
    }

    // --------------------------------------------------------- filter toggle

    /**
     * "Filter" buttons that reveal the filter popup on demand (owner request:
     * no always-open filter forms). Declared in markup as
     *   <button data-filter-target="#transactions-filters">
     * the target is a <form> (or a wrapper) the button shows/hides.
     */
    function initFilterToggle() {
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-filter-target]');
            if (!btn || !btn.dataset.filterTarget) return;
            const target = document.querySelector(btn.dataset.filterTarget);
            if (!target) return;
            target.hidden = !target.hidden;
            btn.setAttribute('aria-expanded', target.hidden ? 'false' : 'true');
            if (!target.hidden) {
                target.querySelector('input, select, textarea, button')?.focus();
            }
        });
    }

    // ------------------------------------------------------ category by type

    /**
     * The "Tambah Transaksi" form shows only the categories that fit the
     * chosen type: expense rows list only expense categories, income rows only
     * income ones (transfer hides the field entirely via data-when-transfer).
     * Handled here, delegated — batch rows clone via <template>, so a change
     * listener on the container id name would miss freshly cloned rows.
     */
    function filterCategoriesForType(typeSelect) {
        const root = typeSelect.closest('.trx-row') || typeSelect.form || document;
        const type = typeSelect.value;
        root.querySelectorAll('[data-kat-group]').forEach((group) => {
            group.hidden = group.dataset.katGroup !== type;
        });
        const category = root.querySelector('select[name$="[category_id]"], select[name="category_id"]');
        if (category && category.selectedOptions[0]) {
            const group = category.selectedOptions[0].closest('[data-kat-group]');
            if (group && group.dataset.katGroup !== type) category.value = '';
        }
    }

    function initCategoryByType() {
        document.addEventListener('change', (e) => {
            const t = e.target.matches('select[name="type"]') || e.target.matches('select[name$="[type]"]')
                ? e.target
                : null;
            if (!t) return;
            filterCategoriesForType(t);
        });
        if (document.querySelector('[data-kat-group]')) {
            document.querySelectorAll('select[name="type"], select[name$="[type]"]').forEach(filterCategoriesForType);
        }
    }

    App.filterCategoriesForType = filterCategoriesForType;

    // ------------------------------------------------------------------- boot

    document.addEventListener('DOMContentLoaded', () => {
        initSidebar();
        initModalTriggers();
        initOnChange();
        initTheme();
        initUserMenu();
        initPasswordToggle();
        initFilterToggle();
        initCategoryByType();

        // Confirm destructive forms declared with data-confirm.
        document.addEventListener('submit', async (e) => {
            const form = e.target;
            const message = form.dataset?.confirm;
            if (!message) return;

            e.preventDefault();
            const ok = await App.confirm({
                title: form.dataset.confirmTitle || 'Konfirmasi',
                message,
                confirmText: form.dataset.confirmText || 'Ya, lanjutkan',
                danger: form.dataset.confirmDanger === 'true',
            });
            if (ok) form.submit();
        });

        // Clean up any stale PWA Service Worker registrations & caches
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistrations().then((registrations) => {
                for (const reg of registrations) {
                    reg.unregister();
                }
            }).catch(() => {});
        }
        if ('caches' in window) {
            caches.keys().then((keys) => {
                for (const k of keys) {
                    caches.delete(k);
                }
            }).catch(() => {});
        }

        // Automated countdown redirect
        const countdownEl = document.querySelector('[data-countdown-redirect]');
        if (countdownEl) {
            let seconds = parseInt(countdownEl.dataset.countdownRedirect, 10) || 3;
            const timerEl = document.getElementById('countdown-timer');
            const targetUrl = countdownEl.dataset.redirectUrl || '/login';
            const interval = setInterval(() => {
                seconds -= 1;
                if (timerEl) timerEl.textContent = String(seconds);
                if (seconds <= 0) {
                    clearInterval(interval);
                    window.location.href = targetUrl;
                }
            }, 1000);
        }
    });
})();

