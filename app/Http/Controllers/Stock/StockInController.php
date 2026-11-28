<?php

namespace App\Http\Controllers\Stock;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Support\Quantity;
use App\Support\Stock\StockLedger;
use App\Support\Stock\StockQuantityInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class StockInController extends Controller
{
    public function create(Item $item): View
    {
        return view('stock.in', ['item' => $item->load(['unit', 'altUnit'])]);
    }

    public function store(Request $request, Item $item, StockLedger $ledger): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'string', 'max:20'],
            'unit' => ['required', 'in:base,alt'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $milli = StockQuantityInput::toBaseMilli($item->load(['unit', 'altUnit']), $data['quantity'], $data['unit']);
        $ledger->record($item, $milli, StockMovementType::StockIn, note: $data['note'] ?? null);

        return redirect()->route('items.show', $item)->with('status', __('Added :qty to stock.', [
            'qty' => Quantity::format($milli).' '.$item->unit->code,
        ]));
    }
}
