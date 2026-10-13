<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\SystemBackupLog;
use Aws\S3\S3Client;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\Filesystem as LaravelFilesystem;
use Illuminate\Support\Collection;
use League\Flysystem\AwsS3V3\PortableVisibilityConverter;
use League\Flysystem\Filesystem as Flysystem;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use RuntimeException;

/**
 * Local + S3-compatible backups.
 *
 * The dump runs mysqldump against the same credentials Laravel uses for the
 * mysql connection (pushed into the container by docker-compose), then the
 * plain SQL file is gzip-compressed in PHP so we never shell out beyond the
 * dump itself. Retention pruning touches local files only — uploaded objects
 * are managed by the bucket's lifecycle rules.
 *
 * Secrets (S3 key/secret) live in `settings` marked is_secret so the panel
 * never prints them back.
 */
class BackupService
{
    /** @return string Absolute path to the local backup directory. */
    public function directory(): string
    {
        return base_path('backups');
    }

    /** @return Collection<int, array{name: string, size: int, modified: int}> */
    public function localFiles(): Collection
    {
        $dir = $this->directory();

        if (! is_dir($dir)) {
            return collect();
        }

        $files = [];

        foreach (glob($dir.'/*.sql.gz') ?: [] as $path) {
            $files[] = [
                'name'     => basename($path),
                'size'     => (int) filesize($path),
                'modified' => (int) filemtime($path),
            ];
        }

        usort($files, static fn (array $a, array $b) => $b['modified'] <=> $a['modified']);

        return collect($files);
    }

    /**
     * Run a full dump. Returns the target file name on success.
     *
     * @throws RuntimeException when mysqldump is missing or the dump fails
     */
    public function createDump(string $stamp = null): string
    {
        $stamp ??= now()->format('Ymd_His');
        $config = config('database.connections.mysql');
        $binary = (new \Symfony\Component\Process\ExecutableFinder())->find('mysqldump');

        if ($binary === null) {
            throw new RuntimeException('mysqldump tidak ditemukan di container.');
        }

        $dir = $this->directory();
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException("Direktori backup tidak bisa dibuat: {$dir}");
        }

        $plain = $dir.'/.'.$stamp.'.sql';
        $target = $dir.'/moneyrecord_'.$stamp.'.sql.gz';

        $dump = new \Symfony\Component\Process\Process([
            $binary,
            '--single-transaction',
            '--quick',
            '--routines',
            '--triggers',
            '--result-file='.$plain,
            '--host='.$config['host'],
            '--port='.(string) $config['port'],
            '--user='.$config['username'],
            '--password='.$config['password'],
            '--databases',
            $config['database'],
        ]);
        $dump->setTimeout(300);
        $dump->run();

        if (! $dump->isSuccessful() || ! is_file($plain)) {
            @unlink($plain);

            throw new RuntimeException('Dump gagal: '.trim($dump->getErrorOutput() ?: $dump->getOutput()));
        }

        try {
            $in = fopen($plain, 'rb');
            $out = gzopen($target, 'wb9');

            if ($in === false || $out === false) {
                throw new RuntimeException('Tidak bisa membuka file untuk kompresi.');
            }

            stream_copy_to_stream($in, $out);
            fclose($in);
            gzclose($out);

            return basename($target);
        } finally {
            @unlink($plain);
        }
    }

    /** Delete local backups beyond the newest $keep. Returns the count removed. */
    public function pruneLocal(int $keep): int
    {
        $files = $this->localFiles()->values();

        if ($keep < 0) {
            $keep = 0;
        }

        $removed = 0;

        foreach ($files->slice($keep) as $file) {
            if (@unlink($this->directory().'/'.$file['name'])) {
                $removed++;
            }
        }

        return $removed;
    }

    /** @return array{enabled: bool, config: array<string, string>} */
    public function s3Config(): array
    {
        $enabled = (bool) Setting::get('backup.s3_enabled', false);
        $needed = ['backup.s3_bucket', 'backup.s3_key', 'backup.s3_secret'];

        foreach ($needed as $key) {
            if (! filled(Setting::get($key))) {
                return ['enabled' => false, 'config' => []];
            }
        }

        return [
            'enabled' => $enabled,
            'config'  => [
                'endpoint' => (string) Setting::get('backup.s3_endpoint', ''),
                'region'   => (string) Setting::get('backup.s3_region', 'auto'),
                'bucket'   => (string) Setting::get('backup.s3_bucket'),
                'prefix'   => trim((string) Setting::get('backup.s3_prefix', ''), '/'),
                'key'      => (string) Setting::get('backup.s3_key'),
                'secret'   => (string) Setting::get('backup.s3_secret'),
            ],
        ];
    }

    /** Upload a local backup file to the configured S3-compatible bucket. */
    public function uploadToS3(string $file): bool
    {
        $info = $this->s3Config();

        if (! $info['enabled']) {
            return false;
        }

        $filesystem = $this->s3Filesystem($info['config']);
        $path = ltrim($info['config']['prefix'].'/'.basename($file), '/');

        $stream = @fopen($this->directory().'/'.basename($file), 'rb');

        if ($stream === false) {
            return false;
        }

        try {
            $filesystem->writeStream($path, $stream, ['visibility' => 'private']);

            return true;
        } finally {
            fclose($stream);
        }
    }

    /** Build a Flysystem wrapper over the S3-compatible endpoint. */
    public function s3Filesystem(array $config): Filesystem
    {
        $client = new S3Client([
            'version'                 => 'latest',
            'region'                  => $config['region'],
            'endpoint'                => filled($config['endpoint']) ? $config['endpoint'] : null,
            'credentials'             => [
                'key'    => $config['key'],
                'secret' => $config['secret'],
            ],
            'use_path_style_endpoint' => true,
        ]);

        $adapter = new AwsS3V3Adapter(
            $client,
            $config['bucket'],
            $config['prefix'],
            new PortableVisibilityConverter(),
        );

        return new LaravelFilesystem($adapter);
    }

    /**
     * Record the outcome of a run against both the backup log table and the
     * last-run settings, so the panel can show one source of truth.
     */
    public function record(string $file, string $status, string $location = 'local', string $error = ''): void
    {
        $path = $location === 'local' ? $this->directory().'/'.$file : null;
        $exists = $path !== null && is_file($path);

        try {
            SystemBackupLog::create([
                'file_name'  => $file,
                'location'   => $location,
                'status'     => $status,
                'size_bytes' => $exists ? (filesize($path) ?: null) : null,
                'sha256'     => $exists ? hash_file('sha256', $path) : null,
                'error'      => $error === '' ? null : \Illuminate\Support\Str::limit($error, 1000),
            ]);
        } finally {
            Setting::set('backup.last_run_at', now()->toDateTimeString(), 'backup');
            Setting::set('backup.last_status', $status, 'backup');
            Setting::set('backup.last_file', $file, 'backup');
            Setting::set('backup.last_error', $error, 'backup');
        }
    }
}