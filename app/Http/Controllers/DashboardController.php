<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Support\Tenancy\CurrentBusiness;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function __invoke(CurrentBusiness $current): View
    {
        return view('dashboard', [
            'business' => $current->require(),
            'lowStockCount' => auth()->user()->can('stock.view') ? Item::lowStock()->count() : null,
        ]);
    }
}
