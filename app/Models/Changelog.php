<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Changelog extends Model
{
    use HasFactory, HasUuids;

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected $keyType = 'string';
    public $incrementing = false;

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

    protected function casts(): array
    {
        return [
            'items'         => 'array',
            'is_published'  => 'boolean',
            'release_date'  => 'date',
            'display_order' => 'integer',
        ];
    }
}
