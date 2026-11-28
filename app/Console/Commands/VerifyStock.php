<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Checks every item's running stock against the sum of its ledger movements, across all shops. */
final class VerifyStock extends Command
{
    protected $signature = 'kada:stock-verify';

    protected $description = 'Check that each item\'s stock matches its stock history';

    public function handle(): int
    {
        $mismatches = DB::table('items')
            ->leftJoin('stock_movements', 'stock_movements.item_id', '=', 'items.id')
            ->groupBy('items.id', 'items.business_id', 'items.stock_qty_milli')
            ->select('items.id', 'items.business_id', 'items.stock_qty_milli', DB::raw('COALESCE(SUM(stock_movements.quantity_milli), 0) as ledger'))
            ->havingRaw('items.stock_qty_milli <> COALESCE(SUM(stock_movements.quantity_milli), 0)')
            ->get();

        foreach ($mismatches as $row) {
            $this->error("shop #{$row->business_id} item #{$row->id}: cached {$row->stock_qty_milli}, ledger {$row->ledger}");
        }

        if ($mismatches->isNotEmpty()) {
            return self::FAILURE;
        }

        $this->info('All stock matches its history.');

        return self::SUCCESS;
    }
}
