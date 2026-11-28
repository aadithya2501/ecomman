<?php

namespace App\Models;

use App\Enums\AdjustmentReason;
use App\Enums\StockMovementType;
use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One change to an item's stock. Written once by StockLedger; never edited or deleted. */
class StockMovement extends Model
{
    use BelongsToBusiness;

    public const UPDATED_AT = null;

    protected $fillable = [
        'business_id', 'item_id', 'type', 'quantity_milli', 'balance_after_milli',
        'reason', 'note', 'user_id', 'reference_type', 'reference_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'reason' => AdjustmentReason::class,
            'quantity_milli' => 'integer',
            'balance_after_milli' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Stock movements are never edited.'));
        static::deleting(fn () => throw new LogicException('Stock movements are never deleted.'));
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
