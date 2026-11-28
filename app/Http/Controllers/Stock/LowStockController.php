<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\View\View;

final class LowStockController extends Controller
{
    public function __invoke(): View
    {
        return view('stock.low', ['items' => Item::lowStock()->with('unit')->paginate(50)]);
    }
}
