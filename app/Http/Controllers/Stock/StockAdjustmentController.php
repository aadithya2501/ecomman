<?php

namespace App\Http\Controllers\Stock;

use App\Enums\AdjustmentReason;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Support\Stock\StockLedger;
use App\Support\Stock\StockQuantityInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class StockAdjustmentController extends Controller
{
    public function create(Item $item): View
    {
        return view('stock.adjust', ['item' => $item->load(['unit', 'altUnit'])]);
    }

    public function store(Request $request, Item $item, StockLedger $ledger): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'string', 'max:20'],
            'unit' => ['required', 'in:base,alt'],
            'direction' => ['required', 'in:add,remove'],
            'reason' => ['required', Rule::enum(AdjustmentReason::class)],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['reason.required' => __('Pick a reason for the adjustment.')]);

        $milli = StockQuantityInput::toBaseMilli($item->load(['unit', 'altUnit']), $data['quantity'], $data['unit']);
        $ledger->record(
            $item,
            $data['direction'] === 'remove' ? -$milli : $milli,
            StockMovementType::Adjustment,
            AdjustmentReason::from($data['reason']),
            $data['note'] ?? null,
        );

        return redirect()->route('items.show', $item)->with('status', __('Stock adjusted.'));
    }
}
