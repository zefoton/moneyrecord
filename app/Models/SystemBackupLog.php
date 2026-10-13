<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * One row per automatic or manual backup attempt.
 *
 * Successes and failures share the table so "did last night's run work?" is a
 * single query — if we only stored successes, a silent outage would look like
 * "no backups" and nobody would notice until the DB was gone.
 */
class SystemBackupLog extends Model
{
    use HasUuids;

    protected $table = 'system_backup_logs';

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected $keyType = 'string';

    public $incrementing = false;

    /** @var list<string> */
    protected $fillable = [
        'file_name',
        'location',
        'status',
        'size_bytes',
        'sha256',
        'error',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }
}