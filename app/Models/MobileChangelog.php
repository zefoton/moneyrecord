<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class MobileChangelog extends Model
{
    use HasUuids;

    protected $table = 'mobile_changelogs';

    protected $fillable = [
        'version',
        'title',
        'badge_label',
        'badge_class',
        'summary',
        'items',
        'release_date',
        'is_published',
        'display_order',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected function casts(): array
    {
        return [
            'items'         => 'array',
            'release_date'  => 'date',
            'is_published'  => 'boolean',
            'display_order' => 'integer',
        ];
    }
}

