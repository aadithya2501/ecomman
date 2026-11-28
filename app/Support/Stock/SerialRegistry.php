<?php

namespace App\Support\Stock;

use App\Models\Item;
use App\Models\ItemSerial;
use App\Models\StockMovement;
use Illuminate\Validation\ValidationException;

/**
 * Serial numbers for serial-tracked items. Call inside the same transaction
 * as the StockLedger movement, so a rejected serial undoes the stock change.
 */
final class SerialRegistry
{
    /** @param  array<int, mixed>  $serials */
    public function receive(Item $item, array $serials, StockMovement $movement): void
    {
        $clean = $this->normalise($serials);
        $units = $this->units($movement);

        if (count($clean) !== count($serials) || in_array('', $clean, true)) {
            $this->fail(__('Fill in every serial number.'));
        }
        if (count($clean) !== $units) {
            $this->fail(__('Enter exactly :count serial numbers, one for each unit.', ['count' => $units]));
        }
        if (count(array_unique($clean)) !== count($clean)) {
            $this->fail(__('The same serial number is entered twice.'));
        }

        $existing = ItemSerial::where('item_id', $item->id)->whereIn('serial', $clean)->pluck('serial');
        if ($existing->isNotEmpty()) {
            $this->fail(__('Already recorded for this item: :serials', ['serials' => $existing->implode(', ')]));
        }

        foreach ($clean as $serial) {
            ItemSerial::create([
                'business_id' => $item->business_id,
                'item_id' => $item->id,
                'serial' => $serial,
                'status' => 'in_stock',
                'stock_movement_id' => $movement->id,
            ]);
        }
    }

    /** @param  array<int, mixed>  $serials */
    public function writeOff(Item $item, array $serials, StockMovement $movement): void
    {
        $clean = array_values(array_unique(array_filter($this->normalise($serials), fn ($s) => $s !== '')));

        if (count($clean) !== $this->units($movement)) {
            $this->fail(__('Pick exactly :count serial numbers, one for each unit.', ['count' => $this->units($movement)]));
        }

        $inStock = ItemSerial::where('item_id', $item->id)->where('status', 'in_stock')->whereIn('serial', $clean)->lockForUpdate()->get();
        if ($inStock->count() !== count($clean)) {
            $this->fail(__('Only serial numbers that are in stock can be removed.'));
        }

        ItemSerial::whereKey($inStock->modelKeys())->update(['status' => 'written_off', 'stock_movement_id' => $movement->id]);
    }

    /** @return list<string> */
    public function normalise(array $serials): array
    {
        return array_values(array_map(fn ($s) => mb_strtoupper(trim((string) $s)), $serials));
    }

    private function units(StockMovement $movement): int
    {
        if (abs($movement->quantity_milli) % 1000 !== 0) {
            $this->fail(__('Serial-numbered items are counted in whole units.'));
        }

        return intdiv(abs($movement->quantity_milli), 1000);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['serials' => $message]);
    }
}
