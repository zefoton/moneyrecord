<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class MobileAppRelease extends Model
{
    use HasUuids;

    protected $table = 'mobile_app_releases';

    protected $fillable = [
        'version',
        'filename',
        'original_name',
        'size',
        'size_bytes',
        'file_path',
        'is_active',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected function casts(): array
    {
        return [
            'is_active'  => 'boolean',
            'size_bytes' => 'integer',
        ];
    }
}