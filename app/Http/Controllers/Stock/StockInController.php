<?php

namespace App\Http\Controllers\Stock;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Support\Quantity;
use App\Support\Stock\SerialRegistry;
use App\Support\Stock\StockLedger;
use App\Support\Stock\StockQuantityInput;
use App\Http\Responses\FormResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class StockInController extends Controller
{
    public function create(Item $item): View
    {
        return view('stock.in', ['item' => $item->load(['unit', 'altUnit'])]);
    }

    public function store(Request $request, Item $item, StockLedger $ledger, SerialRegistry $serials): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'string', 'max:20'],
            'unit' => ['required', 'in:base,alt'],
            'note' => ['nullable', 'string', 'max:255'],
            'serials' => ['nullable', 'array', 'max:1000'],
        ]);

        // Serial-numbered items are always counted in their base unit.
        $unitChoice = $item->track_serials ? 'base' : $data['unit'];
        $milli = StockQuantityInput::toBaseMilli($item->load(['unit', 'altUnit']), $data['quantity'], $unitChoice);

        DB::transaction(function () use ($item, $milli, $data, $ledger, $serials) {
            $movement = $ledger->record($item, $milli, StockMovementType::StockIn, note: $data['note'] ?? null);
            if ($item->track_serials) {
                $serials->receive($item, $data['serials'] ?? [], $movement);
            }
        });

        return FormResponse::done($request, __('Added :qty to stock.', [
            'qty' => Quantity::format($milli).' '.$item->unit->code,
        ]), route('items.show', $item));
    }
}
