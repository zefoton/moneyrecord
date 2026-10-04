<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetSetting extends Model
{
    /** @use HasFactory<\Database\Factories\BudgetSettingFactory> */
    use HasFactory, HasUuids;

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected $keyType = 'string';

    public $incrementing = false;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'expense_limit_enabled',
        'expense_limit',
        'income_target_enabled',
        'income_target',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'expense_limit_enabled' => 'boolean',
            'expense_limit' => 'decimal:2',
            'income_target_enabled' => 'boolean',
            'income_target' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}