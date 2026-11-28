<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Support\DataTables\DataTable;
use App\Support\Quantity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class LowStockController extends Controller
{
    public function __invoke(Request $request): View|JsonResponse
    {
        $canReceive = $request->user()->can('stock.receive');

        // Item::lowStock() already orders furthest-below first; that order stays unless a column is sorted.
        $table = DataTable::of(Item::lowStock()->with('unit'), [
            'item' => ['sort' => 'items.name', 'render' => fn (Item $i) => '<a href="'.e(route('items.show', $i)).'" class="font-medium hover:text-accent">'.e($i->name).'</a>'
                .'<p class="text-xs text-zinc-500">'.e($i->sku).'</p>'],
            'stock' => ['sort' => 'items.stock_qty_milli', 'class' => 'text-right tabular-nums whitespace-nowrap', 'render' => fn (Item $i) => '<span class="font-semibold '
                .($i->stock_qty_milli < 0 ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400').'">'.e(Quantity::format($i->stock_qty_milli)).'</span> <span class="text-zinc-400">'.e($i->unit->code).'</span>'],
            'reorder' => ['sort' => 'items.reorder_level_milli', 'class' => 'text-right tabular-nums whitespace-nowrap text-zinc-500', 'render' => fn (Item $i) => e(Quantity::format($i->reorder_level_milli).' '.$i->unit->code)],
            'actions' => ['class' => 'text-right', 'render' => fn (Item $i) => $canReceive
                ? '<a href="'.e(route('stock.in.create', $i)).'" data-modal class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-accent hover:bg-accent/10">'.e(__('Stock in')).'</a>'
                : ''],
        ], ['items.name', 'items.sku', 'items.barcode']);

        return $request->has('draw') ? $table->respond($request) : view('stock.low', [
            'columns' => $table->columnsForBrowser(['item' => __('Item'), 'stock' => __('In stock'), 'reorder' => __('Reorder at'), 'actions' => '']),
            'page' => $table->page($request),
        ]);
    }
}
