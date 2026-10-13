<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Piutang (receivable) & Hutang (payable) — both tied to an asset balance.
 *
 * Balance rules (single source of truth — also used by DebtService):
 *   piutang created -> asset.balance -= amount   (money lent out, not ours)
 *   hutang  created -> asset.balance += amount   (money borrowed, ours)
 *   any payment     -> asset.balance += amount   (money comes back to us)
 */
class Debt extends Model
{
    /** @use HasFactory<\Database\Factories\DebtFactory> */
    use HasFactory, HasUuids;

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected $keyType = 'string';

    public $incrementing = false;

    public const TYPE_PIUTANG = 'piutang';
    public const TYPE_HUTANG = 'hutang';

    public const STATUS_UNPAID = 'unpaid';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID = 'paid';
    public const STATUS_CANCELLED = 'cancelled';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'contact_id',
        'type',
        'name',
        'amount',
        'paid_amount',
        'date',
        'due_date',
        'description',
        'asset_id',
        'status',
        'reminder_sent',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'reminder_sent' => 'boolean',
        ];
    }

    // --------------------------------------------------------------- relations

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DebtPayment::class)->latest('payment_date');
    }

    // ----------------------------------------------------------------- scopes

    #[Scope]
    protected function ownedBy(Builder $query, string $userId): void
    {
        $query->where('user_id', $userId);
    }

    #[Scope]
    protected function ofType(Builder $query, string $type): void
    {
        $query->where('type', $type);
    }

    /** Still owed — excludes fully settled and cancelled records. */
    #[Scope]
    protected function outstanding(Builder $query): void
    {
        $query->whereIn('status', [self::STATUS_UNPAID, self::STATUS_PARTIAL]);
    }

    // ----------------------------------------------------------------- helpers

    public function remaining(): float
    {
        return round((float) $this->amount - (float) $this->paid_amount, 2);
    }

    public function isSettled(): bool
    {
        return in_array($this->status, [self::STATUS_PAID, self::STATUS_CANCELLED], true);
    }

    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && ! $this->isSettled()
            && $this->due_date->endOfDay()->isPast();
    }

    /**
     * Days until due. Negative means overdue.
     */
    public function daysUntilDue(): ?int
    {
        return $this->due_date !== null
            ? (int) Carbon::today()->diffInDays($this->due_date->startOfDay(), false)
            : null;
    }

    public function progressPercent(): int
    {
        $amount = (float) $this->amount;

        if ($amount <= 0) {
            return 0;
        }

        return (int) min(100, round(((float) $this->paid_amount / $amount) * 100));
    }

    /**
     * Effect of CREATING this debt on the linked asset balance.
     */
    public function creationDelta(): float
    {
        return $this->type === self::TYPE_PIUTANG
            ? -(float) $this->amount
            : (float) $this->amount;
    }
}