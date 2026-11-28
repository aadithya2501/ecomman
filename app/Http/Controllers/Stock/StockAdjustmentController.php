<?php

namespace App\Http\Controllers\Stock;

use App\Enums\AdjustmentReason;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Support\Stock\SerialRegistry;
use App\Support\Stock\StockLedger;
use App\Support\Stock\StockQuantityInput;
use App\Http\Responses\FormResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class StockAdjustmentController extends Controller
{
    public function create(Item $item): View
    {
        return view('stock.adjust', [
            'item' => $item->load(['unit', 'altUnit']),
            'inStockSerials' => $item->track_serials
                ? $item->serials()->where('status', 'in_stock')->orderBy('serial')->pluck('serial')
                : collect(),
        ]);
    }

    public function store(Request $request, Item $item, StockLedger $ledger, SerialRegistry $serials): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'string', 'max:20'],
            'unit' => ['required', 'in:base,alt'],
            'direction' => ['required', 'in:add,remove'],
            'reason' => ['required', Rule::enum(AdjustmentReason::class)],
            'note' => ['nullable', 'string', 'max:255'],
            'serials' => ['nullable', 'array', 'max:1000'],
        ], ['reason.required' => __('Pick a reason for the adjustment.')]);

        $unitChoice = $item->track_serials ? 'base' : $data['unit'];
        $milli = StockQuantityInput::toBaseMilli($item->load(['unit', 'altUnit']), $data['quantity'], $unitChoice);
        $removing = $data['direction'] === 'remove';

        DB::transaction(function () use ($item, $milli, $removing, $data, $ledger, $serials) {
            $movement = $ledger->record(
                $item,
                $removing ? -$milli : $milli,
                StockMovementType::Adjustment,
                AdjustmentReason::from($data['reason']),
                $data['note'] ?? null,
            );

            if ($item->track_serials) {
                $removing
                    ? $serials->writeOff($item, $data['serials'] ?? [], $movement)
                    : $serials->receive($item, $data['serials'] ?? [], $movement);
            }
        });

        return FormResponse::done($request, __('Stock adjusted.'), route('items.show', $item));
    }
}
