<?php

namespace App\Actions\Catalogue;

use App\Enums\StockMovementType;
use App\Models\Item;
use App\Models\Unit;
use App\Models\User;
use App\Support\Money;
use App\Support\Quantity;
use App\Support\Stock\SerialRegistry;
use App\Support\Stock\StockLedger;
use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Creates or updates an item from validated form input. Applies the price
 * rules: only prices.edit sets selling prices, only view-cost sets cost, and
 * feature-gated fields are ignored for shops without the feature.
 */
final class SaveItem
{
    public function __construct(
        private CurrentBusiness $current,
        private StockLedger $ledger,
        private SerialRegistry $serials,
    ) {}

    /** @param  array<string, mixed>  $data  validated by SaveItemRequest::rulesFor */
    public function handle(array $data, User $by, ?Item $item = null): Item
    {
        $business = $this->current->require();
        $baseUnit = Unit::findOrFail($data['unit_id']);

        // Every stock figure is counted in the base unit, so it is fixed once stock has been recorded.
        if ($item && (int) $item->unit_id !== $baseUnit->id && $item->movements()->exists()) {
            throw ValidationException::withMessages(['unit_id' => __('The unit cannot change after stock has been recorded, because the stock history is counted in it. Add a new item instead.')]);
        }

        $attributes = [
            'name' => trim($data['name']),
            'category_id' => $data['category_id'] ?? null,
            'barcode' => filled($data['barcode'] ?? null) ? trim($data['barcode']) : null,
            'hsn_code' => filled($data['hsn_code'] ?? null) ? $data['hsn_code'] : null,
            'gst_rate_bp' => (int) $data['gst_rate_bp'],
            'unit_id' => $baseUnit->id,
            'alt_unit_id' => filled($data['alt_unit_id'] ?? null) ? (int) $data['alt_unit_id'] : null,
            'reorder_level_milli' => $this->quantity($data, 'reorder_level', $baseUnit, allowZero: true),
            'is_active' => (bool) ($data['is_active'] ?? $item?->is_active ?? true),
        ];
        $attributes['alt_unit_factor_milli'] = $attributes['alt_unit_id']
            ? $this->quantity($data, 'alt_unit_factor', $baseUnit, allowZero: false)
            : null;

        if (filled($data['sku'] ?? null)) {
            $attributes['sku'] = trim($data['sku']);
        } elseif ($item === null) {
            $attributes['sku'] = $this->nextSku();
        }

        if ($by->can('prices.edit')) {
            $attributes['mrp_paise'] = Money::parse($data['mrp'] ?? null);
            $attributes['sale_price_paise'] = Money::parse($data['sale_price'] ?? null);
            if ($business->hasFeature('trade_price')) {
                $attributes['trade_price_paise'] = Money::parse($data['trade_price'] ?? null);
            }
        }

        if ($by->can('view-cost')) {
            $attributes['cost_price_paise'] = Money::parse($data['cost_price'] ?? null);
        }

        if ($business->hasFeature('warranty')) {
            $attributes['warranty_months'] = filled($data['warranty_months'] ?? null) ? (int) $data['warranty_months'] : null;
        }

        if ($item === null && $business->hasFeature('serial_numbers')) {
            $attributes['track_serials'] = (bool) ($data['track_serials'] ?? false);
        }

        // Opening stock is only taken when the item is created; later changes go through stock forms.
        $openingMilli = $item === null ? $this->quantity($data, 'opening_stock', $baseUnit, allowZero: true) : null;

        $serials = $data['serials'] ?? [];

        return DB::transaction(function () use ($item, $attributes, $openingMilli, $serials) {
            if ($item === null) {
                $created = Item::create($attributes);
                if ($openingMilli) {
                    $movement = $this->ledger->record($created, $openingMilli, StockMovementType::Opening);
                    if ($created->track_serials) {
                        $this->serials->receive($created, $serials, $movement);
                    }
                }

                return $created;
            }

            $item->update($attributes);

            return $item;
        });
    }

    private function quantity(array $data, string $field, Unit $unit, bool $allowZero): ?int
    {
        if (blank($data[$field] ?? null)) {
            return null;
        }

        try {
            $milli = Quantity::parse((string) $data[$field], $unit->allows_decimal);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([$field => $unit->allows_decimal
                ? __('Enter a number with up to 3 decimals.')
                : __(':unit is counted in whole numbers.', ['unit' => $unit->name])]);
        }

        if ($milli < 0 || (! $allowZero && $milli === 0)) {
            throw ValidationException::withMessages([$field => __('Enter a number above zero.')]);
        }

        return $milli;
    }

    private function nextSku(): string
    {
        // Automatic SKUs are zero-padded, so the longest then highest one is the latest.
        // Deleted items keep their SKU, so they count too.
        $latest = Item::withTrashed()->where('sku', 'like', 'ITM-%')
            ->orderByRaw('LENGTH(sku) DESC')->orderByDesc('sku')
            ->value('sku');

        return sprintf('ITM-%05d', ($latest ? (int) substr($latest, 4) : 0) + 1);
    }
}
