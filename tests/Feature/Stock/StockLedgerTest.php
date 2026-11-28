<?php

use App\Enums\AdjustmentReason;
use App\Enums\StockMovementType;
use App\Models\Item;
use App\Support\Stock\StockLedger;
use Illuminate\Support\Facades\DB;

it('records a movement and updates the running balance', function () {
    [$u] = actingInBusiness('owner');
    $item = Item::factory()->create();

    app(StockLedger::class)->record($item, 5000, StockMovementType::StockIn);
    $m = app(StockLedger::class)->record($item, -1500, StockMovementType::Adjustment, AdjustmentReason::Damaged);

    expect($item->fresh()->stock_qty_milli)->toBe(3500)
        ->and($m->balance_after_milli)->toBe(3500)
        ->and($m->user_id)->toBe($u->id)
        ->and($m->reason)->toBe(AdjustmentReason::Damaged);
});

it('refuses zero and reasonless adjustments', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create();

    expect(fn () => app(StockLedger::class)->record($item, 0, StockMovementType::StockIn))->toThrow(InvalidArgumentException::class)
        ->and(fn () => app(StockLedger::class)->record($item, -1000, StockMovementType::Adjustment))->toThrow(InvalidArgumentException::class);
    expect($item->fresh()->stock_qty_milli)->toBe(0);
});

it('allows stock to go negative', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create();

    app(StockLedger::class)->record($item, -2000, StockMovementType::Adjustment, AdjustmentReason::CountCorrection);

    expect($item->fresh()->stock_qty_milli)->toBe(-2000);
});

it('works from a stale copy of the item', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create();
    $stale = Item::find($item->id);

    app(StockLedger::class)->record($item, 1000, StockMovementType::StockIn);
    app(StockLedger::class)->record($stale, 1000, StockMovementType::StockIn);

    expect($item->fresh()->stock_qty_milli)->toBe(2000);
});

it('never edits a movement', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create();
    $m = app(StockLedger::class)->record($item, 1000, StockMovementType::StockIn);

    expect(fn () => $m->update(['quantity_milli' => 5]))->toThrow(LogicException::class);
});

it('verifies cached stock against the ledger', function () {
    actingInBusiness('owner');
    $item = Item::factory()->create();
    app(StockLedger::class)->record($item, 1000, StockMovementType::StockIn);

    $this->artisan('kada:stock-verify')->assertExitCode(0);

    DB::table('items')->where('id', $item->id)->update(['stock_qty_milli' => 999]);
    $this->artisan('kada:stock-verify')->expectsOutputToContain("item #{$item->id}")->assertExitCode(1);
});
