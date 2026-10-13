<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SystemBackupLog;
use App\Services\AdminAudit;
use App\Services\BackupService;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Modul 6 — System & Developer Tools.
 *
 * Superadmin-only, including the routes: queue payloads and Laravel log files
 * routinely contain enough context (customer identifiers, stack traces, env
 * details) that a staff admin should never see them on a screen.
 */
class SystemController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
        private readonly SecurityLogger $security,
    ) {}

    public function index(): View
    {
        return view('admin.sistem', [
            'backups'      => app(BackupService::class),
            'logs'         => app(BackupService::class)->localFiles(),
            'backupLogs'   => SystemBackupLog::query()->orderByDesc('created_at')->limit(10)->get(),
            'lastRun'      => Setting::get('backup.last_run_at'),
            'lastStatus'   => Setting::get('backup.last_status'),
            'lastFile'     => Setting::get('backup.last_file'),
            'lastError'    => Setting::get('backup.last_error'),
            'dir'          => app(BackupService::class)->directory(),
            'maintenance'  => app()->isDownForMaintenance(),
            's3'           => app(BackupService::class)->s3Config(),
            'logFiles'     => $this->logFiles(),
            'queuePending' => $this->queueSize(),
            'failed'       => app('queue.failer')->all(),
        ]);
    }

    // ------------------------------------------------------------------ Logs

    public function log(): View
    {
        return view('admin.sistem-log', [
            'files'    => $this->logFiles(),
            'entries'  => [],
            'counts'   => ['ALL' => 0],
            'level'    => 'ALL',
            'query'    => '',
            'lines'    => 500,
            'selected' => null,
        ]);
    }

    public function logView(Request $request, string $file): View
    {
        // The URL never carries the .log suffix: nginx denies any URI ending
        // in .log to keep raw log files out of the web root, and a hole for
        // this one path would weaken that rule for everyone.
        $file = basename($file);
        if (! \Illuminate\Support\Str::endsWith($file, '.log')) {
            $file .= '.log';
        }
        $files = $this->logFiles();

        abort_if(! in_array($file, $files->pluck('name')->all(), true), 404);

        $path = storage_path('logs/'.$file);
        $lines = (int) $request->integer('lines', 500);
        $level = strtoupper((string) $request->string('level', 'ALL'));
        $query = \Illuminate\Support\Str::trim((string) $request->string('q'));

        $entries = $this->parseLogEntries($this->tail($path, max(50, min($lines, 5000))));

        // Tally every level present in the tail so the filter pills can show
        // real counts instead of a blind "there might be errors in here".
        $counts = ['ALL' => count($entries)];
        foreach ($entries as $entry) {
            $counts[$entry['level']] = ($counts[$entry['level']] ?? 0) + 1;
        }

        if ($level !== 'ALL') {
            $entries = array_values(array_filter($entries, fn ($e) => $e['level'] === $level));
        }
        if ($query !== '') {
            $entries = array_values(array_filter($entries, fn ($e) => stripos($e['raw'], $query) !== false));
        }

        return view('admin.sistem-log', [
            'files'    => $files,
            'selected' => $file,
            'entries'  => $entries,
            'counts'   => $counts,
            'level'    => $level,
            'query'    => $query,
            'lines'    => $lines,
            'size'     => (int) filesize($path),
        ]);
    }

    /**
     * Parse the tail of a Laravel log into structured entries so the panel can
     * render badges instead of a raw wall of text. Returns entries in file
     * order; a stack trace or a multi-line context is kept as one entry's raw
     * continuation lines (expandable in the view via <details>, no JS).
     *
     * @param  string  $content
     * @return list<array{ts: string, env: string, level: string, msg: string, lines: list<string>, raw: string}>
     */
    private function parseLogEntries(string $content): array
    {
        $entries = [];
        $current = null;

        foreach (preg_split('/\R/', $content) ?: [] as $line) {
            if (preg_match('/^\[(\d{4}-\d{2}-\d{2}[^\]]+)\]\s+(?:(\w+)\.)?(ALERT|CRITICAL|ERROR|WARNING|NOTICE|INFO|DEBUG)\b(.*)$/', $line, $m)) {
                if ($current !== null) {
                    $entries[] = $current;
                }
                $msg = preg_replace('/^\s*:\s*/', '', (string) $m[4]);
                $current = [
                    'ts'    => $m[1],
                    'env'   => $m[2] ?? 'local',
                    'level' => $m[3],
                    'msg'   => $msg === '' ? '(tanpa pesan)' : $msg,
                    'lines' => [$line],
                    'raw'   => $line,
                ];
            } else {
                // Continuation of the previous entry (stack trace, context)…
                if ($current !== null) {
                    $current['lines'][] = $line;
                    $current['raw'] .= "\n".$line;
                    continue;
                }
                // …or the very first line is already a bare Laravel line that
                // lacks the [timestamp] prefix (some legacy/synthetic files).
                if (preg_match('/^(?:(\w+)\.)?(ALERT|CRITICAL|ERROR|WARNING|NOTICE|INFO|DEBUG)\s*:\s*(.*)$/', $line, $m)) {
                    $current = [
                        'ts'    => '—',
                        'env'   => $m[1] ?? 'local',
                        'level' => $m[2],
                        'msg'   => $m[3] === '' ? '(tanpa pesan)' : $m[3],
                        'lines' => [$line],
                        'raw'   => $line,
                    ];
                    continue;
                }
                $current = [
                    'ts'    => '—',
                    'env'   => 'local',
                    'level' => 'INFO',
                    'msg'   => $line,
                    'lines' => [$line],
                    'raw'   => $line,
                ];
            }
        }
        if ($current !== null) {
            $entries[] = $current;
        }

        return $entries;
    }

    public function logDelete(string $file): RedirectResponse
    {
        $file = basename($file);
        if (! \Illuminate\Support\Str::endsWith($file, '.log')) {
            $file .= '.log';
        }
        $files = $this->logFiles();

        abort_if(! in_array($file, $files->pluck('name')->all(), true), 404);

        $path = storage_path('logs/'.$file);

        @unlink($path);

        $this->audit->record(request()->user(), 'system.log_deleted', null, [], [], 'Hapus log: '.$file);
        $this->security->fromRequest('system.log_deleted', 'success', ['file' => $file]);

        return redirect()->route('admin.sistem.logs')->with('success', 'Log "'.$file.'" dihapus.');
    }

    // --------------------------------------------------------------- Queue

    public function queue(): View
    {
        return view('admin.sistem-antrean', [
            'queuePending' => $this->queueSize(),
            'failed'       => app('queue.failer')->all(),
        ]);
    }

    public function queueRetry(Request $request, string $id): RedirectResponse
    {

        $this->remember('queue.failed_retried', ['id' => $id]);

        try {
            Artisan::call('queue:retry', ['id' => [$id]]);
            $message = 'Pekerjaan yang gagal diantrekan ulang.';
        } catch (\Throwable $e) {
            $message = 'Antrean ulang gagal: '.$e->getMessage();
        }

        $this->audit->record($request->user(), 'system.queue.retry', null, [], ['id' => $id], $message);
        $this->security->fromRequest('system.queue.failed.retry');

        return back()->with('success', $message);
    }

    public function queueRetryAll(Request $request): RedirectResponse
    {

        try {
            Artisan::call('queue:retry', ['id' => ['all']]);
            $message = 'Semua pekerjaan gagal diantrekan ulang.';
        } catch (\Throwable $e) {
            $message = 'Antrean ulang gagal: '.$e->getMessage();
        }

        $this->audit->record($request->user(), 'system.queue.retry_all', null, [], [], $message);
        $this->security->fromRequest('system.queue.failed.retry_all');

        return back()->with('success', $message);
    }

    public function queueForget(Request $request, string $id): RedirectResponse
    {

        try {
            Artisan::call('queue:forget', ['id' => $id]);
            $message = 'Catatan pekerjaan gagal dihapus.';
        } catch (\Throwable $e) {
            $message = 'Penghapusan gagal: '.$e->getMessage();
        }

        $this->audit->record($request->user(), 'system.queue.forget', null, [], ['id' => $id], $message);
        $this->security->fromRequest('system.queue.failed.forget');

        return back()->with('success', $message);
    }

    public function queuePurge(Request $request): RedirectResponse
    {

        try {
            Artisan::call('queue:flush');
            $message = 'Semua catatan pekerjaan gagal dibersihkan.';
        } catch (\Throwable $e) {
            $message = 'Pembersihan gagal: '.$e->getMessage();
        }

        $this->audit->record($request->user(), 'system.queue.purge', null, [], [], $message);
        $this->security->fromRequest('system.queue.failed.purge');

        return back()->with('success', $message);
    }

    // -------------------------------------------------------------- Backup

    public function backupNow(Request $request): RedirectResponse
    {

        $backup = app(BackupService::class);

        try {
            $file = $backup->createDump();
        } catch (\Throwable $e) {
            $backup->record('', 'failed', 'local', $e->getMessage());

            return back()->with('error', 'Backup gagal: '.$e->getMessage());
        }

        $backup->record($file, 'success', 'local');

        if ($backup->s3Config()['enabled']) {
            try {
                $backup->uploadToS3($file);
                $backup->record($file, 'success', 's3');
            } catch (\Throwable $e) {
                $backup->record($file, 'failed', 's3', $e->getMessage());
            }
        }

        try {
            $removed = $backup->pruneLocal((int) Setting::get('backup.retention', 7));
        } catch (\Throwable $e) {
            $removed = 0;
        }

        $this->audit->record($request->user(), 'system.backup.run', null, [], ['file' => $file, 'pruned' => $removed], 'Backup manual: '.$file);
        $this->security->fromRequest('system.backup.run', 'success', ['file' => $file, 'pruned' => $removed]);

        return back()->with('success', 'Backup selesai: '.$file.($removed > 0 ? " (".$removed.' lama dipangkas)' : ''));
    }

    public function backupDelete(Request $request, string $file): RedirectResponse
    {

        $dir = app(BackupService::class)->directory();
        $path = $dir.'/'.basename($file);

        abort_if(! is_file($path), 404);

        @unlink($path);

        $this->audit->record($request->user(), 'system.backup.delete', null, [], ['file' => $file], 'Hapus file backup: '.$file);
        $this->security->fromRequest('system.backup.delete', 'success', ['file' => $file]);

        return back()->with('success', 'File backup "'.$file.'" dihapus.');
    }

    public function backupDownload(Request $request, string $file): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $dir = app(BackupService::class)->directory();
        $safeName = basename($file);
        $path = $dir.'/'.$safeName;

        abort_if(! is_file($path), 404);

        $this->audit->record($request->user(), 'system.backup.download', null, [], ['file' => $safeName], 'Unduh file backup: '.$safeName);
        $this->security->fromRequest('system.backup.download', 'success', ['file' => $safeName]);

        return response()->download($path, $safeName, [
            'Content-Type' => 'application/gzip',
        ]);
    }

    public function backupRestore(Request $request, string $file): RedirectResponse
    {
        $backup = app(BackupService::class);
        $safeName = basename($file);
        $path = $backup->directory().'/'.$safeName;

        abort_if(! is_file($path), 404);

        try {
            $backup->restore($safeName);
        } catch (\Throwable $e) {
            $this->audit->record($request->user(), 'system.backup.restore', null, [], ['file' => $safeName, 'error' => $e->getMessage()], 'Gagal restore database: '.$safeName);
            $this->security->fromRequest('system.backup.restore', 'failed', ['file' => $safeName, 'error' => $e->getMessage()]);

            return back()->with('error', 'Restore gagal: '.$e->getMessage());
        }

        $this->audit->record($request->user(), 'system.backup.restore', null, [], ['file' => $safeName], 'Restore database dari file: '.$safeName);
        $this->security->fromRequest('system.backup.restore', 'success', ['file' => $safeName]);

        return back()->with('success', 'Database berhasil dipulihkan dari file "'.$safeName.'".');
    }

    public function backupUploadRestore(Request $request): RedirectResponse
    {
        $request->validate([
            'backup_file' => ['required', 'file', 'max:102400'],
        ]);

        $uploaded = $request->file('backup_file');
        $origName = $uploaded->getClientOriginalName();
        $ext = strtolower($uploaded->getClientOriginalExtension());

        if (! in_array($ext, ['sql', 'gz'], true) && ! str_ends_with(strtolower($origName), '.sql.gz')) {
            return back()->with('error', 'Format file tidak didukung. Harap unggah file .sql atau .sql.gz.');
        }

        $backup = app(BackupService::class);
        $tempPath = $uploaded->getRealPath();

        try {
            $backup->restoreFromPath($tempPath);
        } catch (\Throwable $e) {
            $this->audit->record($request->user(), 'system.backup.upload_restore', null, [], ['file' => $origName, 'error' => $e->getMessage()], 'Gagal restore unggahan: '.$origName);
            $this->security->fromRequest('system.backup.upload_restore', 'failed', ['file' => $origName, 'error' => $e->getMessage()]);

            return back()->with('error', 'Restore dari file unggahan gagal: '.$e->getMessage());
        }

        $this->audit->record($request->user(), 'system.backup.upload_restore', null, [], ['file' => $origName], 'Restore database dari unggahan: '.$origName);
        $this->security->fromRequest('system.backup.upload_restore', 'success', ['file' => $origName]);

        return back()->with('success', 'Database berhasil dipulihkan dari file unggahan "'.$origName.'".');
    }

    public function backupConfig(Request $request): RedirectResponse
    {
        // Flat underscore names on purpose: a dotted `backup.*` key makes
        // Laravel's validator treat it as a nested array, so a "required" rule
        // cannot see the flat form input.
        $data = $request->validate([
            'backup_enabled'     => ['nullable', 'boolean'],
            'backup_hour'        => ['required', 'integer', 'min:0', 'max:23'],
            'backup_retention'   => ['required', 'integer', 'min:0', 'max:365'],
            'backup_s3_enabled'  => ['nullable', 'boolean'],
            'backup_s3_endpoint' => ['nullable', 'url', 'max:255'],
            'backup_s3_region'   => ['nullable', 'string', 'max:64'],
            'backup_s3_bucket'   => ['nullable', 'string', 'max:255'],
            'backup_s3_prefix'   => ['nullable', 'string', 'max:255'],
            'backup_s3_key'      => ['nullable', 'string', 'max:255'],
            'backup_s3_secret'   => ['nullable', 'string', 'max:255'],
        ], [], [
            'backup_hour'      => 'jam backup',
            'backup_retention' => 'retensi',
        ]);

        $s3Enabled = $request->boolean('backup_s3_enabled');

        if ($s3Enabled && ! $request->filled('backup_s3_bucket')) {
            return back()->withInput()->withErrors(['backup_s3_bucket' => 'Bucket wajib diisi saat S3 aktif.']);
        }

        // Secrets are only overwritten when a new value is typed — the panel
        // never echoes them back, so an empty field means "keep the old key".
        $secret = $request->filled('backup_s3_secret')
            ? $request->input('backup_s3_secret')
            : Setting::get('backup.s3_secret');

        Setting::set('backup.enabled', $request->boolean('backup_enabled'), 'backup');
        Setting::set('backup.hour', (int) $data['backup_hour'], 'backup');
        Setting::set('backup.retention', (int) $data['backup_retention'], 'backup');
        Setting::set('backup.s3_enabled', $s3Enabled, 'backup');
        Setting::set('backup.s3_endpoint', $data['backup_s3_endpoint'] ?? '', 'backup');
        Setting::set('backup.s3_region', $data['backup_s3_region'] ?? 'auto', 'backup');
        Setting::set('backup.s3_bucket', $data['backup_s3_bucket'] ?? '', 'backup');
        Setting::set('backup.s3_prefix', $data['backup_s3_prefix'] ?? '', 'backup');
        Setting::set('backup.s3_key', $data['backup_s3_key'] ?? '', 'backup');

        // is_secret can't be set through Setting::set(), and letting the panel
        // echo the value back would defeat the secrecy — the field stays blank
        // in the form and only re-overwrites when a new value is typed.
        $row = Setting::query()->firstOrNew(['key' => 'backup.s3_secret']);
        $row->group = 'backup';
        $row->value = (string) $secret;
        $row->type = 'string';
        $row->is_secret = true;
        $row->save();
        Setting::forgetMemo();

        $this->audit->record($request->user(), 'system.backup.config', null, [], [
            'enabled' => $request->boolean('backup_enabled'),
            'hour'    => (int) $data['backup_hour'],
            's3'      => $s3Enabled,
        ], 'Pengaturan backup diperbarui.');
        $this->security->fromRequest('system.backup.config', 'success', ['enabled' => $request->boolean('backup_enabled'), 's3' => $s3Enabled]);

        return back()->with('success', 'Pengaturan backup disimpan.');
    }

    // --------------------------------------------------------------- Cache

    public function clearCache(Request $request): RedirectResponse
    {

        try {
            Artisan::call('optimize:clear');
            $message = 'Semua cache dibersihkan (config, route, view, event, aplikasi).';
        } catch (\Throwable $e) {
            $message = 'Pembersihan cache gagal: '.$e->getMessage();
        }

        $this->audit->record($request->user(), 'system.cache_cleared', null, [], [], $message);
        $this->security->fromRequest('system.cache_cleared');

        return back()->with('success', $message);
    }

    // ----------------------------------------------------------- Maintenance

    public function maintenance(Request $request): RedirectResponse
    {

        if (app()->isDownForMaintenance()) {
            try {
                Artisan::call('up');
                $message = 'Mode pemeliharaan dimatikan. Aplikasi kembali aktif.';
            } catch (\Throwable $e) {
                $message = 'Gagal mematikan mode pemeliharaan: '.$e->getMessage();
            }
        } else {
            $secret = Str::random(32);
            // The admin is told to open the secret URL once — that sets the
            // bypass cookie, after which the whole app (including /admin)
            // keeps working for them while everyone else sees the 503 page.
            try {
                Artisan::call('down', ['--secret' => $secret]);
                $message = 'Mode pemeliharaan AKTIF. Buka tautan khusus ini SEKALI '
                    .'untuk mendapat akses penuh selama pemeliharaan (jangan dibagikan): '
                    .url($secret);

                $this->security->fromRequest('maintenance.enabled', 'success');
            } catch (\Throwable $e) {
                $message = 'Gagal menyalakan mode pemeliharaan: '.$e->getMessage();
            }
        }

        $this->audit->record(
            $request->user(),
            app()->isDownForMaintenance() ? 'system.maintenance.enabled' : 'system.maintenance.disabled',
            null,
            [],
            [],
            $message,
        );

        return back()->with($message === '' || str_starts_with($message, 'Gagal') ? 'error' : 'success', $message);
    }

    // ------------------------------------------------------------- helpers

    /** @return \Illuminate\Support\Collection<int, array{name: string, size: int, modified: int}> */
    private function logFiles()
    {
        $dir = storage_path('logs');
        $files = [];

        foreach (glob($dir.'/laravel-*.log') ?: [] as $path) {
            $files[] = [
                'name'     => basename($path),
                'size'     => (int) filesize($path),
                'modified' => (int) filemtime($path),
            ];
        }

        usort($files, static fn (array $a, array $b) => $b['modified'] <=> $a['modified']);

        return collect($files);
    }

    /** Read the tail of a possibly huge log without loading it all. */
    private function tail(string $path, int $lines): string
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return '';
        }

        try {
            fseek($handle, max(0, filesize($path) - 512 * 1024));
            $chunk = stream_get_contents($handle);
        } finally {
            fclose($handle);
        }

        $rows = preg_split('/\R/', (string) $chunk);

        return trim(implode("\n", array_slice($rows, -$lines)));
    }

    /** Fresh Redis + failed_jobs picture for the sidebar cards. */
    private function queueSize()
    {
        try {
            $sizes = [];

            foreach (['default', 'emails', 'backups'] as $queue) {
                $sizes[$queue] = Redis::llen('queues:'.$queue);
            }

            return $sizes;
        } catch (\Throwable) {
            // Redis may be unreachable in some dev setups — the card degrades
            // to "tidak diketahui" instead of failing the whole page.
            return [];
        }
    }

    private function remember(string $key, array $value): void
    {
        Setting::set('sys.'.$key, $value, 'system');
    }
}