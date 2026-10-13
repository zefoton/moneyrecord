<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    /** @use HasFactory<\Database\Factories\TransactionFactory> */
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
        'shared_book_id',
        'type',
        'date',
        'amount',
        'category_id',
        'asset_id',
        'to_asset_id',
        'description',
        'notes',
        'image_path',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'amount' => 'decimal:2',
        ];
    }

    public const TYPE_INCOME = 'income';
    public const TYPE_EXPENSE = 'expense';
    public const TYPE_TRANSFER = 'transfer';

    /**
     * Every type this app understands. Used to validate request input.
     *
     * @return list<string>
     */
    public static function types(): array
    {
        return [self::TYPE_INCOME, self::TYPE_EXPENSE, self::TYPE_TRANSFER];
    }

    // --------------------------------------------------------------- relations

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Source asset: where money leaves from, or lands in for income. */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    /** Destination asset — only meaningful for transfers. */
    public function toAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'to_asset_id');
    }

    public function sharedBook(): BelongsTo
    {
        return $this->belongsTo(SharedBook::class, 'shared_book_id');
    }

    // ----------------------------------------------------------------- scopes

    #[Scope]
    protected function ownedBy(Builder $query, string $userId): void
    {
        $query->where('transactions.user_id', $userId);
    }

    #[Scope]
    protected function betweenDates(Builder $query, string $from, string $to): void
    {
        $query->whereBetween('transactions.date', [$from, $to]);
    }

    /**
     * Matches a transaction touching an asset in either direction, so
     * "filter by asset" shows inbound transfers too.
     */
    #[Scope]
    protected function involvingAsset(Builder $query, string $assetId): void
    {
        $query->where(function (Builder $q) use ($assetId) {
            $q->where('transactions.asset_id', $assetId)
                ->orWhere('transactions.to_asset_id', $assetId);
        });
    }

    // ----------------------------------------------------------------- helpers

    public function isTransfer(): bool
    {
        return $this->type === self::TYPE_TRANSFER;
    }

    /**
     * Signed effect of this transaction on $asset->balance.
     *   income  -> +amount
     *   expense -> -amount
     *   transfer-> -amount (money leaves the source asset)
     */
    public function sourceDelta(): float
    {
        return $this->type === self::TYPE_INCOME
            ? (float) $this->amount
            : -(float) $this->amount;
    }

    /**
     * Effect on the destination asset. Only transfers move money onward.
     */
    public function destinationDelta(): float
    {
        return $this->isTransfer() ? (float) $this->amount : 0.0;
    }
}