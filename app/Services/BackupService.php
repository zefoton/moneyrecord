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
     * @throws RuntimeException when dump fails
     */
    public function createDump(?string $stamp = null): string
    {
        $stamp ??= now()->format('Ymd_His');

        $dir = $this->directory();
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException("Direktori backup tidak bisa dibuat: {$dir}");
        }
        if (! is_writable($dir)) {
            @chmod($dir, 0777);
        }

        $target = $dir.'/moneyrecord_'.$stamp.'.sql.gz';

        $connection = config('database.default', 'pgsql');

        if ($connection === 'pgsql') {
            $this->dumpPgsql($target, $stamp);

            return basename($target);
        }

        if ($connection === 'sqlite') {
            $this->dumpSqlite($target);

            return basename($target);
        }

        if ($connection === 'mysql') {
            $this->dumpMysql($target, $stamp);

            return basename($target);
        }

        throw new RuntimeException("Driver database '{$connection}' tidak didukung untuk backup.");
    }

    /**
     * Export PostgreSQL database via pg_dump if available, or pure PDO fallback.
     */
    protected function dumpPgsql(string $target, string $stamp): void
    {
        $config = config('database.connections.pgsql');
        $canProcOpen = function_exists('proc_open');
        $binary = $canProcOpen ? (new \Symfony\Component\Process\ExecutableFinder())->find('pg_dump') : null;

        if ($canProcOpen && $binary !== null) {
            $dir = $this->directory();
            $plain = $dir.'/.'.$stamp.'.sql';

            $env = [
                'PGPASSWORD' => (string) ($config['password'] ?? ''),
            ];

            $dump = new \Symfony\Component\Process\Process([
                $binary,
                '-h', (string) ($config['host'] ?? '127.0.0.1'),
                '-p', (string) ($config['port'] ?? 5432),
                '-U', (string) ($config['username'] ?? 'postgres'),
                '-d', (string) ($config['database'] ?? 'moneyrecord'),
                '--clean',
                '--if-exists',
                '--inserts',
                '--column-inserts',
                '-F', 'p',
                '-f', $plain,
            ], null, $env);
            $dump->setTimeout(300);
            $dump->run();

            if ($dump->isSuccessful() && is_file($plain)) {
                try {
                    $in = fopen($plain, 'rb');
                    $out = gzopen($target, 'wb9');

                    if ($in !== false && $out !== false) {
                        stream_copy_to_stream($in, $out);
                        fclose($in);
                        gzclose($out);
                        @unlink($plain);

                        return;
                    }
                } finally {
                    @unlink($plain);
                }
            }
        }

        // Pure PHP PDO fallback
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            $config['host'] ?? '127.0.0.1',
            $config['port'] ?? '5432',
            $config['database'] ?? 'moneyrecord'
        );
        $pdo = new \PDO($dsn, $config['username'] ?? 'postgres', $config['password'] ?? '');
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        $out = gzopen($target, 'wb9');
        if ($out === false) {
            throw new RuntimeException("Tidak bisa membuat file backup terkompresi di {$target}");
        }

        try {
            gzwrite($out, "-- Money Record Database Backup\n");
            gzwrite($out, "-- Driver: PostgreSQL (Pure PDO Stream)\n");
            gzwrite($out, "-- Tanggal: ".now()->toIso8601String()."\n\n");
            gzwrite($out, "SET statement_timeout = 0;\nSET client_encoding = 'UTF8';\n");
            gzwrite($out, "SET session_replication_role = 'replica';\n\n");

            $tables = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public' AND table_type = 'BASE TABLE' ORDER BY table_name")->fetchAll(\PDO::FETCH_COLUMN);

            // First pass: CREATE TABLE and TRUNCATE all tables upfront so CASCADE deletes don't wipe data later
            $tablesMeta = [];
            foreach ($tables as $table) {
                $quotedTable = '"'.str_replace('"', '""', $table).'"';

                $colsStmt = $pdo->prepare("SELECT column_name, data_type, character_maximum_length, is_nullable, column_default FROM information_schema.columns WHERE table_schema = 'public' AND table_name = :table ORDER BY ordinal_position");
                $colsStmt->execute(['table' => $table]);
                $colsMeta = $colsStmt->fetchAll(\PDO::FETCH_ASSOC);

                if (empty($colsMeta)) {
                    continue;
                }

                $colDefs = [];
                $colNames = [];
                foreach ($colsMeta as $c) {
                    $cName = '"'.str_replace('"', '""', $c['column_name']).'"';
                    $colNames[] = $cName;
                    $type = $c['data_type'];
                    if (! empty($c['character_maximum_length'])) {
                        $type .= "({$c['character_maximum_length']})";
                    }
                    $nullDef = ($c['is_nullable'] === 'NO') ? 'NOT NULL' : 'NULL';
                    $defaultDef = ! empty($c['column_default']) ? 'DEFAULT '.$c['column_default'] : '';
                    $colDefs[] = trim("{$cName} {$type} {$defaultDef} {$nullDef}");
                }

                gzwrite($out, "CREATE TABLE IF NOT EXISTS {$quotedTable} (\n  ".implode(",\n  ", $colDefs)."\n);\n");
                gzwrite($out, "TRUNCATE TABLE {$quotedTable} CASCADE;\n");

                $tablesMeta[$table] = [
                    'quotedTable' => $quotedTable,
                    'colNames' => $colNames,
                    'colsMeta' => $colsMeta,
                ];
            }

            // Second pass: INSERT all data
            foreach ($tablesMeta as $table => $meta) {
                $quotedTable = $meta['quotedTable'];
                $colNames = $meta['colNames'];
                $colsMeta = $meta['colsMeta'];

                $stmt = $pdo->query("SELECT * FROM {$quotedTable}");
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $vals = [];
                    foreach ($colsMeta as $c) {
                        $colKey = $c['column_name'];
                        $val = $row[$colKey] ?? null;
                        if ($val === null) {
                            $vals[] = 'NULL';
                        } elseif ($c['data_type'] === 'boolean') {
                            $vals[] = in_array($val, [1, '1', true, 'true', 't'], true) ? 'true' : 'false';
                        } elseif (is_int($val) || is_float($val)) {
                            $vals[] = (string) $val;
                        } else {
                            $vals[] = $pdo->quote((string) $val);
                        }
                    }
                    gzwrite($out, "INSERT INTO {$quotedTable} (".implode(', ', $colNames).') VALUES ('.implode(', ', $vals).");\n");
                }
                gzwrite($out, "\n");

                try {
                    $seqName = $pdo->query("SELECT pg_get_serial_sequence('{$quotedTable}', 'id')")->fetchColumn();
                    if ($seqName) {
                        gzwrite($out, "SELECT setval('{$seqName}', COALESCE((SELECT MAX(id) FROM {$quotedTable}), 1));\n");
                    }
                } catch (\Throwable $e) {
                }
            }

            gzwrite($out, "SET session_replication_role = 'origin';\n");
        } finally {
            gzclose($out);
        }
    }

    /**
     * Export SQLite database directly to compressed SQL via PDO without shelling out.
     */
    protected function dumpSqlite(string $target): void
    {
        $databasePath = config('database.connections.sqlite.database');
        if (! $databasePath) {
            $databasePath = database_path('database.sqlite');
        }

        if (! is_file($databasePath)) {
            throw new RuntimeException("File database SQLite tidak ditemukan: {$databasePath}");
        }

        $pdo = new \PDO('sqlite:'.$databasePath);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        $out = gzopen($target, 'wb9');
        if ($out === false) {
            throw new RuntimeException("Tidak bisa membuat file backup terkompresi di {$target}");
        }

        try {
            gzwrite($out, "-- Money Record Database Backup\n");
            gzwrite($out, "-- Driver: SQLite\n");
            gzwrite($out, "-- Tanggal: ".now()->toIso8601String()."\n\n");
            gzwrite($out, "PRAGMA foreign_keys = OFF;\n");
            gzwrite($out, "BEGIN TRANSACTION;\n\n");

            $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(\PDO::FETCH_ASSOC);

            foreach ($tables as $t) {
                $tableName = $t['name'];
                $quotedTable = '"'.str_replace('"', '""', $tableName).'"';

                gzwrite($out, "DROP TABLE IF EXISTS {$quotedTable};\n");
                gzwrite($out, $t['sql'].";\n");

                $stmt = $pdo->query("SELECT * FROM {$quotedTable}");
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $cols = array_keys($row);
                    $vals = array_map(function ($val) use ($pdo) {
                        if ($val === null) {
                            return 'NULL';
                        }
                        if (is_int($val) || is_float($val)) {
                            return (string) $val;
                        }

                        return $pdo->quote((string) $val);
                    }, array_values($row));

                    $quotedCols = array_map(fn ($c) => '"'.str_replace('"', '""', $c).'"', $cols);
                    gzwrite($out, "INSERT INTO {$quotedTable} (".implode(', ', $quotedCols).') VALUES ('.implode(', ', $vals).");\n");
                }
                gzwrite($out, "\n");
            }

            $others = $pdo->query("SELECT type, name, sql FROM sqlite_master WHERE type IN ('view', 'trigger', 'index') AND name NOT LIKE 'sqlite_%' AND sql IS NOT NULL ORDER BY type, name")->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($others as $item) {
                gzwrite($out, $item['sql'].";\n");
            }

            gzwrite($out, "\nCOMMIT;\nPRAGMA foreign_keys = ON;\n");
        } finally {
            gzclose($out);
        }
    }

    /**
     * Export MySQL database via mysqldump if available, or pure PDO fallback.
     */
    protected function dumpMysql(string $target, string $stamp): void
    {
        $config = config('database.connections.mysql');
        $canProcOpen = function_exists('proc_open');
        $binary = $canProcOpen ? (new \Symfony\Component\Process\ExecutableFinder())->find('mysqldump') : null;

        if ($canProcOpen && $binary !== null) {
            $dir = $this->directory();
            $plain = $dir.'/.'.$stamp.'.sql';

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

                throw new RuntimeException('Dump mysqldump gagal: '.trim($dump->getErrorOutput() ?: $dump->getOutput()));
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

                return;
            } finally {
                @unlink($plain);
            }
        }

        // Pure PHP PDO fallback
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'] ?? '127.0.0.1',
            $config['port'] ?? '3306',
            $config['database'] ?? '',
            $config['charset'] ?? 'utf8mb4'
        );
        $pdo = new \PDO($dsn, $config['username'] ?? 'root', $config['password'] ?? '');
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        $out = gzopen($target, 'wb9');
        if ($out === false) {
            throw new RuntimeException("Tidak bisa membuat file backup terkompresi di {$target}");
        }

        try {
            gzwrite($out, "-- Money Record Database Backup\n");
            gzwrite($out, "-- Driver: MySQL (Pure PDO)\n");
            gzwrite($out, "-- Tanggal: ".now()->toIso8601String()."\n\n");
            gzwrite($out, "SET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

            $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(\PDO::FETCH_NUM);
            foreach ($tables as $tRow) {
                $table = $tRow[0];
                $quotedTable = '`'.str_replace('`', '``', $table).'`';
                gzwrite($out, "DROP TABLE IF EXISTS {$quotedTable};\n");

                $createRow = $pdo->query("SHOW CREATE TABLE {$quotedTable}")->fetch(\PDO::FETCH_ASSOC);
                $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? '';
                gzwrite($out, $createSql.";\n\n");

                $stmt = $pdo->query("SELECT * FROM {$quotedTable}");
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $cols = array_keys($row);
                    $vals = array_map(function ($val) use ($pdo) {
                        if ($val === null) {
                            return 'NULL';
                        }
                        if (is_int($val) || is_float($val)) {
                            return (string) $val;
                        }

                        return $pdo->quote((string) $val);
                    }, array_values($row));

                    $quotedCols = array_map(fn ($c) => '`'.str_replace('`', '``', $c).'`', $cols);
                    gzwrite($out, "INSERT INTO {$quotedTable} (".implode(', ', $quotedCols).') VALUES ('.implode(', ', $vals).");\n");
                }
                gzwrite($out, "\n");
            }

            gzwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            gzclose($out);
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

    /**
     * Restore database from a named local backup file in the backups directory.
     *
     * @throws RuntimeException
     */
    public function restore(string $filename): void
    {
        $safeName = basename($filename);
        $path = $this->directory().'/'.$safeName;

        if (! is_file($path)) {
            throw new RuntimeException("File backup tidak ditemukan: {$safeName}");
        }

        $this->restoreFromPath($path);
    }

    /**
     * Restore database from any given file path (.sql or .sql.gz).
     *
     * @throws RuntimeException
     */
    public function restoreFromPath(string $path): void
    {
        if (! is_file($path)) {
            throw new RuntimeException("File backup tidak ditemukan di: {$path}");
        }

        $connection = config('database.default', 'pgsql');

        if ($connection === 'pgsql') {
            $this->restorePgsql($path);

            return;
        }

        if ($connection === 'sqlite') {
            $this->restoreSqlite($path);

            return;
        }

        if ($connection === 'mysql') {
            $this->restoreMysql($path);

            return;
        }

        throw new RuntimeException("Driver database '{$connection}' tidak didukung untuk restore.");
    }

    /**
     * Restore PostgreSQL database.
     *
     * Prefers the `psql` client, which understands every pg_dump construct
     * (COPY blocks, `\restrict` meta-commands, …) and is what `restore.sh`
     * uses. When psql is unavailable the dump is replayed through PDO, which
     * handles both `--inserts` dumps and plain COPY-formatted dumps.
     */
    protected function restorePgsql(string $path): void
    {
        if ($this->restorePgsqlViaClient($path)) {
            return;
        }

        $this->restorePgsqlViaPdo($path);
    }

    /**
     * Pipe the (possibly gzipped) dump through psql.
     *
     * @return bool True when psql handled the dump, false when it is unavailable.
     */
    protected function restorePgsqlViaClient(string $path): bool
    {
        if (! function_exists('proc_open')) {
            return false;
        }

        $binary = (new \Symfony\Component\Process\ExecutableFinder())->find('psql');

        if ($binary === null) {
            return false;
        }

        $config = config('database.connections.pgsql');

        $stream = gzopen($path, 'rb');
        if ($stream === false) {
            throw new RuntimeException("Tidak bisa membuka file backup: {$path}");
        }

        // gzread transparently returns the raw bytes of an uncompressed .sql too.
        $sql = '';
        while (! gzeof($stream)) {
            $chunk = gzread($stream, 1048576);
            if ($chunk === false) {
                break;
            }
            $sql .= $chunk;
        }
        gzclose($stream);

        $process = new \Symfony\Component\Process\Process([
            $binary,
            '-h', (string) ($config['host'] ?? '127.0.0.1'),
            '-p', (string) ($config['port'] ?? 5432),
            '-U', (string) ($config['username'] ?? 'postgres'),
            '-d', (string) ($config['database'] ?? 'moneyrecord'),
            '-v', 'ON_ERROR_STOP=1',
            '-q',
            '-f', '-',
        ], null, [
            'PGPASSWORD' => (string) ($config['password'] ?? ''),
        ]);
        $process->setTimeout(600);
        $process->setInput($sql);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Restore database gagal: '.trim($process->getErrorOutput() ?: $process->getOutput()));
        }

        return true;
    }

    /**
     * Pure-PDO restore fallback: streams statements and executes them. COPY
     * data blocks are loaded through pdo_pgsql's COPY API so pg_dump's default
     * COPY format restores as faithfully as an `--inserts` dump would.
     */
    protected function restorePgsqlViaPdo(string $path): void
    {
        $config = config('database.connections.pgsql');
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            $config['host'] ?? '127.0.0.1',
            $config['port'] ?? '5432',
            $config['database'] ?? 'moneyrecord'
        );
        $pdo = new \PDO($dsn, $config['username'] ?? 'postgres', $config['password'] ?? '');
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        $gz = gzopen($path, 'rb');
        if ($gz === false) {
            throw new RuntimeException("Tidak bisa membuka file backup: {$path}");
        }

        $copy = null;

        try {
            $pdo->exec("SET session_replication_role = 'replica';");

            $batch = '';

            while (! gzeof($gz)) {
                $line = gzgets($gz);
                if ($line === false) {
                    break;
                }

                // Inside a COPY ... FROM stdin block: capture rows verbatim
                // until the terminating backslash-dot line.
                if ($copy !== null) {
                    if (rtrim($line, "\r\n") === '\\.') {
                        fflush($copy['handle']);
                        fclose($copy['handle']);
                        $pdo->pgsqlCopyFromFile($copy['table'], $copy['path'], "\t", "\\\\N", $copy['fields']);
                        @unlink($copy['path']);
                        $copy = null;
                        continue;
                    }

                    fwrite($copy['handle'], $line);
                    continue;
                }

                $trimmed = trim($line);

                // Skip comments and psql specific meta-commands.
                if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '\\')) {
                    continue;
                }

                $batch .= $line;

                if (! str_ends_with($trimmed, ';')) {
                    continue;
                }

                $statement = trim($batch);
                $batch = '';

                if (preg_match('/^COPY\s+(.*?)\s+FROM\s+stdin;/is', $statement, $matches)) {
                    $target = trim($matches[1]);
                    $table = $target;
                    $fields = null;

                    if (preg_match('/^(.+?)\s*\((.*)\)$/s', $target, $parts)) {
                        $table = trim($parts[1]);
                        $fields = trim($parts[2]);
                    }

                    $tmp = tempnam(sys_get_temp_dir(), 'mr_copy_');
                    $copy = [
                        'table'  => $table,
                        'fields' => $fields,
                        'path'   => $tmp,
                        'handle' => fopen($tmp, 'wb'),
                    ];
                    continue;
                }

                $this->execPgsqlStatement($pdo, $statement);
            }

            if (trim($batch) !== '') {
                $this->execPgsqlStatement($pdo, trim($batch));
            }

            $pdo->exec("SET session_replication_role = 'origin';");
            $pdo->exec("SET search_path = public;");
        } finally {
            if ($copy !== null) {
                if (is_resource($copy['handle'])) {
                    fclose($copy['handle']);
                }
                @unlink($copy['path']);
            }
            gzclose($gz);
        }
    }

    /** Execute one restored statement, tolerating `DROP ... IF EXISTS` misses. */
    protected function execPgsqlStatement(\PDO $pdo, string $statement): void
    {
        try {
            $pdo->exec($statement);
        } catch (\Throwable $e) {
            if (! str_contains($e->getMessage(), 'does not exist')) {
                throw new RuntimeException('Gagal mengeksekusi restore: '.$e->getMessage());
            }
        }
    }

    /**
     * Restore SQLite database from SQL stream.
     */
    protected function restoreSqlite(string $path): void
    {
        $databasePath = config('database.connections.sqlite.database');
        if (! $databasePath) {
            $databasePath = database_path('database.sqlite');
        }

        $pdo = new \PDO('sqlite:'.$databasePath);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        $gz = gzopen($path, 'rb');
        if ($gz === false) {
            throw new RuntimeException("Tidak bisa membaca file: {$path}");
        }

        try {
            $pdo->exec('PRAGMA foreign_keys = OFF;');
            $pdo->exec('BEGIN TRANSACTION;');

            $batch = '';
            while (! gzeof($gz)) {
                $line = gzgets($gz);
                if ($line === false) {
                    break;
                }
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                    continue;
                }
                $batch .= $line;
                if (str_ends_with($trimmed, ';')) {
                    $pdo->exec($batch);
                    $batch = '';
                }
            }

            if (trim($batch) !== '') {
                $pdo->exec($batch);
            }

            $pdo->exec('COMMIT;');
            $pdo->exec('PRAGMA foreign_keys = ON;');
        } finally {
            gzclose($gz);
        }
    }

    /**
     * Restore MySQL database from SQL stream.
     */
    protected function restoreMysql(string $path): void
    {
        $config = config('database.connections.mysql');
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'] ?? '127.0.0.1',
            $config['port'] ?? '3306',
            $config['database'] ?? '',
            $config['charset'] ?? 'utf8mb4'
        );
        $pdo = new \PDO($dsn, $config['username'] ?? 'root', $config['password'] ?? '');
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        $gz = gzopen($path, 'rb');
        if ($gz === false) {
            throw new RuntimeException("Tidak bisa membaca file: {$path}");
        }

        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0;');

            $batch = '';
            while (! gzeof($gz)) {
                $line = gzgets($gz);
                if ($line === false) {
                    break;
                }
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                    continue;
                }
                $batch .= $line;
                if (str_ends_with($trimmed, ';')) {
                    $pdo->exec($batch);
                    $batch = '';
                }
            }

            if (trim($batch) !== '') {
                $pdo->exec($batch);
            }

            $pdo->exec('SET FOREIGN_KEY_CHECKS=1;');
        } finally {
            gzclose($gz);
        }
    }
}