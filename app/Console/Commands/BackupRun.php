<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\BackupService;
use Illuminate\Console\Command;

/**
 * Run one automatic backup cycle (used by the scheduler and the panel's
 * "Backup Sekarang" button).
 *
 * Local dump → gzip → prune to retention → optional S3 upload. Every step is
 * recorded in `system_backup_logs` so a silent failure has a row instead of a
 * blind spot.
 */
class BackupRun extends Command
{
    protected $signature = 'backup:run';

    protected $description = 'Jalankan backup database (lokal + S3 bila aktif).';

    public function handle(BackupService $backup): int
    {
        if (! (bool) Setting::get('backup.enabled', true)) {
            $backup->record('', 'failed', 'local', 'Backup otomatis dinonaktifkan.');

            $this->warn('Backup dinonaktifkan; dilewati.');

            return self::SUCCESS;
        }

        try {
            $file = $backup->createDump();
        } catch (\Throwable $e) {
            $backup->record('', 'failed', 'local', $e->getMessage());

            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $backup->record($file, 'success', 'local');

        try {
            $removed = $backup->pruneLocal((int) Setting::get('backup.retention', 7));
            if ($removed > 0) {
                $this->info("Pruned {$removed} old local backup(s).");
            }
        } catch (\Throwable $e) {
            $this->warn('Prune lokal gagal: '.$e->getMessage());
        }

        if (! $backup->s3Config()['enabled']) {
            $this->info('Backup lokal selesai: '.$file);
            $this->info('Backup aktif: '.$backup->directory());

            return self::SUCCESS;
        }

        try {
            $backup->uploadToS3($file);
            $backup->record($file, 'success', 's3');

            $this->info("S3 upload selesai: {$file}");
        } catch (\Throwable $e) {
            $backup->record($file, 'failed', 's3', $e->getMessage());

            $this->error('S3 upload gagal: '.$e->getMessage());

            // The local copy is intact; report failure but do not fail the run.
        }

        return self::SUCCESS;
    }
}