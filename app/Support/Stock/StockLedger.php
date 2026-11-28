<?php

namespace App\Support\Stock;

use App\Enums\AdjustmentReason;
use App\Enums\StockMovementType;
use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** The only code that changes stock. Locks the item, writes the movement, updates the running total. */
final class StockLedger
{
    public function record(
        Item $item,
        int $quantityMilli,
        StockMovementType $type,
        ?AdjustmentReason $reason = null,
        ?string $note = null,
        ?Model $reference = null,
    ): StockMovement {
        if ($quantityMilli === 0) {
            throw new InvalidArgumentException('A stock movement needs a non-zero quantity.');
        }

        if ($type === StockMovementType::Adjustment && $reason === null) {
            throw new InvalidArgumentException('An adjustment needs a reason.');
        }

        return DB::transaction(function () use ($item, $quantityMilli, $type, $reason, $note, $reference) {
            $locked = Item::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $balance = $locked->stock_qty_milli + $quantityMilli;

            Item::query()->whereKey($item->id)->update(['stock_qty_milli' => $balance]);
            $item->setRawAttributes([...$item->getAttributes(), 'stock_qty_milli' => $balance], sync: true);

            return StockMovement::create([
                'business_id' => $locked->business_id,
                'item_id' => $locked->id,
                'type' => $type,
                'quantity_milli' => $quantityMilli,
                'balance_after_milli' => $balance,
                'reason' => $reason,
                'note' => filled($note) ? trim($note) : null,
                'user_id' => auth()->id(),
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
            ]);
        });
    }
}
