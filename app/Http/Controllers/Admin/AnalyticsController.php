<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserAttribution;
use App\Models\Visit;
use App\Models\MobileWebSession;
use App\Services\AdminAudit;
use App\Services\SecurityLogger;
use App\Services\VisitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * BAGIAN 5 — analytics pengunjung (1.10.x) dan Modul 5 — statistik akun &
 * metrik database (1.5.x). Satu halaman, semua agregasi dibaca langsung dari
 * tabel (bukan satelit metrik), jadi invarian uang sama sekali tak tersentuh.
 */
class AnalyticsController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
        private readonly SecurityLogger $security,
    ) {}

    public function index(Request $request): \Illuminate\Contracts\View\View
    {
        $days = min(90, max(7, (int) $request->query('days', 14)));
        $from = now()->subDays($days)->startOfDay();

        $userStats = $this->userStats();
        $userStats['registrations'] = $this->registrationSeries($from, $days);

        return view('admin.analytics', [
            'days'            => $days,
            'visitors'        => $this->visitorStats($from),
            'utm'             => $this->utmReport(),
            'pages'           => $this->topPages($from),
            'devices'         => $this->deviceBreakdown($from),
            'geo'             => $this->geoBreakdown($from),
            'hourly'          => $this->hourlyHeatmap($from),
            'trend'           => $this->dailyTrend($from, $days),
            'userStats'       => $userStats,
            'dbStats'         => $this->dbStats(),
            'retention'       => $this->retentionCohorts(),
            'trackingEnabled' => boolval(Setting::get('visits.enabled', true)),
            'geoEnabled'      => boolval(Setting::get('visits.geo_enabled', false)),
            'excludeIps'      => (string) Setting::get('visits.exclude_ips', ''),
            'mobileSessions'  => $this->mobileSessionStats(),
        ]);
    }

    public function updateSettings(Request $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'visits_enabled'  => ['sometimes', 'boolean'],
            'visits_geo'      => ['sometimes', 'boolean'],
            'visits_exclude'  => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $enabled = (bool) ($data['visits_enabled'] ?? false);
        $geo = (bool) ($data['visits_geo'] ?? false);

        $old = [
            'visits.enabled'     => boolval(Setting::get('visits.enabled', true)),
            'visits.geo_enabled' => boolval(Setting::get('visits.geo_enabled', false)),
            'visits.exclude_ips' => (string) Setting::get('visits.exclude_ips', ''),
        ];

        Setting::set('visits.enabled', $enabled);
        Setting::set('visits.geo_enabled', $geo);
        Setting::set('visits.exclude_ips', $data['visits_exclude'] ?? '');

        $this->audit->record(
            $request->user(),
            'analytics.settings_updated',
            null,
            $old,
            [
                'visits.enabled'     => $enabled,
                'visits.geo_enabled' => $geo,
                'visits.exclude_ips' => $data['visits_exclude'] ?? '',
            ],
            'Pengaturan pelacakan analytics diperbarui',
        );

        $this->security->fromRequest('analytics.settings_updated', 'success');

        return redirect()->route('admin.analitik.index')
            ->with('status', 'Pengaturan analytics tersimpan.');
    }

    /** @return array<string, mixed> */
    private function visitorStats(\Illuminate\Support\Carbon $from): array
    {
        $range = Visit::query()->where('created_at', '>=', $from);

        $pageviews = (clone $range)->count();
        $unique    = (clone $range)->distinct()->count('session_key');

        // Reconstruct sessions: same session_key, gap <= 30 minutes. A session
        // that pushed exactly one page view counts as a bounce.
        $rows = (clone $range)
            ->select('session_key', 'created_at')
            ->orderBy('session_key')->orderBy('created_at')
            ->get();

        $sessions = 0;
        $singles = 0;

        $bucket = null;
        $last = null;
        $count = 0;

        foreach ($rows as $row) {
            $key = $row->session_key;
            $time = $row->created_at;

            if ($bucket !== $key) {
                if ($bucket !== null) {
                    $sessions++;
                    if ($count === 1) {
                        $singles++;
                    }
                }
                $bucket = $key;
                $count = 1;
                $last = $time;
            } elseif ($last !== null && $last->diffInMinutes($time) > VisitService::SESSION_GAP_MINUTES) {
                $sessions++;
                if ($count === 1) {
                    $singles++;
                }
                $count = 1;
                $last = $time;
            } else {
                $count++;
                $last = $time;
            }
        }

        if ($bucket !== null) {
            $sessions++;
            if ($count === 1) {
                $singles++;
            }
        }

        $bounceRate = $sessions === 0 ? 0 : round($singles / $sessions * 100, 1);

        return [
            'pageviews'  => $pageviews,
            'unique'     => $unique,
            'sessions'   => $sessions,
            'bounceRate' => $bounceRate,
            'avgPerUser' => $unique === 0 ? 0 : round($pageviews / $unique, 1),
        ];
    }

    /** @return list<array{source: string, medium: ?string, campaign: ?string, users: int, active: int, transactions: int}> */
    private function utmReport(): array
    {
        $rows = UserAttribution::query()
            ->select('utm_source', 'utm_medium', 'utm_campaign', DB::raw('count(*) as users'))
            ->whereNotNull('utm_source')
            ->groupBy('utm_source', 'utm_medium', 'utm_campaign')
            ->orderByDesc('users')
            ->limit(15)
            ->get();

        $users = $rows->pluck('utm_source')->all();

        $active = UserAttribution::query()
            ->whereIn('utm_source', $users)
            ->whereHas('user', fn ($q) => $q->where('last_login_at', '>=', now()->subDays(30)))
            ->select('utm_source', DB::raw('count(*) as cnt'))
            ->groupBy('utm_source')
            ->pluck('cnt', 'utm_source')
            ->all();

        $transactions = UserAttribution::query()
            ->whereIn('utm_source', $users)
            ->whereHas('user', fn ($q) => $q->whereHas('transactions'))
            ->select('utm_source', DB::raw('count(*) as cnt'))
            ->groupBy('utm_source')
            ->pluck('cnt', 'utm_source')
            ->all();

        return $rows->map(fn ($r) => [
            'source'       => $r->utm_source,
            'medium'       => $r->utm_medium,
            'campaign'     => $r->utm_campaign,
            'users'        => (int) $r->users,
            'active'       => (int) ($active[$r->utm_source] ?? 0),
            'transactions' => (int) ($transactions[$r->utm_source] ?? 0),
        ])->all();
    }

    /** @return list<array{path: string, value: int}> */
    private function topPages(\Illuminate\Support\Carbon $from): array
    {
        return Visit::query()
            ->where('created_at', '>=', $from)
            ->select('path', DB::raw('count(*) as value'))
            ->groupBy('path')
            ->orderByDesc('value')
            ->limit(10)
            ->get()
            ->map(fn ($r) => ['path' => $r->path, 'value' => (int) $r->value])
            ->all();
    }

    /** @return list<array{device: string, value: int}> */
    private function deviceBreakdown(\Illuminate\Support\Carbon $from): array
    {
        return Visit::query()
            ->where('created_at', '>=', $from)
            ->select('device', DB::raw('count(*) as value'))
            ->groupBy('device')
            ->orderByDesc('value')
            ->get()
            ->map(fn ($r) => ['device' => $r->device, 'value' => (int) $r->value])
            ->all();
    }

    /** @return list<array{country: string, value: int}> */
    private function geoBreakdown(\Illuminate\Support\Carbon $from): array
    {
        $rows = Visit::query()
            ->where('created_at', '>=', $from)
            ->select('country', DB::raw('count(*) as value'))
            ->groupBy('country')
            ->orderByDesc('value')
            ->get();

        return $rows->map(fn ($r) => [
            'country' => $r->country ?? '(tidak diketahui)',
            'value'   => (int) $r->value,
        ])->all();
    }

    /** @return list<array{hour: int, value: int}> */
    private function hourlyHeatmap(\Illuminate\Support\Carbon $from): array
    {
        // HOUR() is MySQL/MariaDB; sqlite and pgsql need driver-aware expressions.
        $driver = DB::connection()->getDriverName();
        $hourExpr = match ($driver) {
            'sqlite' => 'CAST(strftime(\'%H\', created_at) AS INTEGER) as hour',
            'pgsql'  => 'CAST(EXTRACT(HOUR FROM created_at) AS INTEGER) as hour',
            default  => 'HOUR(created_at) as hour',
        };

        return Visit::query()
            ->where('created_at', '>=', $from)
            ->selectRaw($hourExpr.', count(*) as value')
            ->groupBy('hour')
            ->orderBy('hour')
            ->get()
            ->map(fn ($r) => ['hour' => (int) $r->hour, 'value' => (int) $r->value])
            ->all();
    }

    /** @return list<array{label: string, value: int}> */
    private function dailyTrend(\Illuminate\Support\Carbon $from, int $days): array
    {
        $byDay = Visit::query()
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, count(*) as value')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->mapWithKeys(fn ($r) => [(string) $r->day => (int) $r->value])
            ->all();

        $out = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $out[] = [
                'label' => $date->format('d/m'),
                'value' => (int) ($byDay[$date->toDateString()] ?? 0),
            ];
        }

        return $out;
    }

    /** @return list<array{label: string, value: int}> Modul 5: registration trend. */
    private function registrationSeries(\Illuminate\Support\Carbon $from, int $days): array
    {
        $byDay = User::query()
            ->where('created_at', '>=', $from->startOfDay())
            ->selectRaw('DATE(created_at) as day, count(*) as value')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->mapWithKeys(fn ($r) => [(string) $r->day => (int) $r->value])
            ->all();

        $out = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $out[] = [
                'label' => $date->format('d/m'),
                'value' => (int) ($byDay[$date->toDateString()] ?? 0),
            ];
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function userStats(): array
    {
        $total = User::query()->count();
        $lastWeek = User::query()->where('created_at', '>=', now()->subDays(7))->count();
        $dau = User::query()->where('last_login_at', '>=', now()->subDays(1))->count();
        $mau = User::query()->where('last_login_at', '>=', now()->subDays(30))->count();

        // Aktif = make a transaction in the last 30 days; pasif = the rest.
        $active = User::query()
            ->where('created_at', '<=', now()->subDays(30))
            ->whereHas('transactions', fn ($q) => $q->where('created_at', '>=', now()->subDays(30)))
            ->count();

        $passive = max(0, User::query()->where('created_at', '<=', now()->subDays(30))->count() - $active);

        return [
            'total'     => $total,
            'lastWeek'  => $lastWeek,
            'dau'       => $dau,
            'mau'       => $mau,
            'dauMau'    => $mau === 0 ? 0 : round($dau / $mau * 100, 1),
            'active'    => $active,
            'passive'   => $passive,
        ];
    }

    /**
     * Simple weekly retention: cohorts keyed by registration week, then for
     * each following week the share of the cohort that logged in again (any
     * authenticated page view in the visits table counts as activity).
     *
     * @return list<array{label: string, size: int, rates: array<int, int>}>
     */
    private function retentionCohorts(): array
    {
        $starts = [];
        $start = now()->startOfWeek()->subWeeks(7);

        for ($i = 0; $i < 8; $i++) {
            $starts[] = $start->copy()->addWeeks($i);
        }

        $actives = [];

        // Distinct user_id per (week) from visits — once a user is seen in a
        // week, they count as active that week.
        Visit::query()
            ->whereNotNull('user_id')
            ->where('created_at', '>=', $starts[0])
            ->get(['user_id', 'created_at'])
            ->each(function (Visit $visit) use (&$actives): void {
                $week = $visit->created_at->startOfWeek()->toDateString();
                $actives[$visit->user_id][$week] = true;
            });

        $cohorts = [];

        for ($i = 0; $i < 8; $i++) {
            $weekStart = $starts[$i];
            $nextStart = $weekStart->copy()->addWeek();

            $size = User::query()
                ->where('created_at', '>=', $weekStart)
                ->where('created_at', '<', $nextStart)
                ->count();

            if ($size === 0) {
                continue;
            }

            $rates = [];
            $users = User::query()
                ->where('created_at', '>=', $weekStart)
                ->where('created_at', '<', $nextStart)
                ->pluck('id');

            for ($j = 0; $j < 5; $j++) {
                $weekKey = $weekStart->copy()->addWeeks($j)->toDateString();
                $returning = $users->filter(fn ($id) => isset($actives[$id][$weekKey]))->count();
                $rates[] = (int) round($returning / $size * 100);
            }

            $cohorts[] = [
                'label' => $weekStart->format('d/m'),
                'size'  => $size,
                'rates' => $rates,
            ];
        }

        return $cohorts;
    }

    /** @return array<string, mixed> */
    private function dbStats(): array
    {
        $connection = DB::connection()->getName();

        $transactions = DB::table('transactions')->count();
        $assets = DB::table('assets')->count();
        $categories = DB::table('categories')->count();
        $debts = DB::table('debts')->count();
        $payments = DB::table('debt_payments')->count();

        $driver = DB::connection()->getDriverName();
        $sizeMB = null;

        try {
            if ($driver === 'pgsql') {
                $row = DB::selectOne("SELECT ROUND(pg_database_size(current_database())::numeric / 1024 / 1024, 1) AS mb");
                $sizeMB = $row ? (float) $row->mb : null;
            } elseif ($driver === 'mysql') {
                $row = DB::selectOne("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 1) AS mb
                    FROM information_schema.tables WHERE table_schema = DATABASE()");
                $sizeMB = $row ? (float) $row->mb : null;
            }
        } catch (\Throwable) {
            $sizeMB = null;
        }

        return [
            'transactions' => $transactions,
            'assets'       => $assets,
            'categories'   => $categories,
            'debts'        => $debts,
            'payments'     => $payments,
            'sizeMB'       => $sizeMB,
        ];
    }

    /**
     * Statistik & audit akses sesi aplikasi mobile ke portal web via token.
     * @return array<string, mixed>
     */
    private function mobileSessionStats(): array
    {
        $totalSessions = MobileWebSession::count();
        $uniqueUsers   = MobileWebSession::distinct('user_id')->count('user_id');
        $usedSessions  = MobileWebSession::whereNotNull('used_at')->count();
        $activeSessions = MobileWebSession::where('expires_at', '>', now())->count();
        $recent24h     = MobileWebSession::where('created_at', '>=', now()->subDay())->count();

        $recentList = MobileWebSession::with('user')
            ->latest('created_at')
            ->limit(15)
            ->get();

        $topPaths = MobileWebSession::select('target_path', DB::raw('count(*) as count'))
            ->groupBy('target_path')
            ->orderByDesc('count')
            ->limit(6)
            ->get();

        return [
            'total_sessions'  => $totalSessions,
            'unique_users'    => $uniqueUsers,
            'used_sessions'   => $usedSessions,
            'active_sessions' => $activeSessions,
            'recent_24h'      => $recent24h,
            'recent_list'     => $recentList,
            'top_paths'       => $topPaths,
        ];
    }
}