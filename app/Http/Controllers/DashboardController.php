<?php

namespace App\Http\Controllers;

use App\Support\Tenancy\CurrentBusiness;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function __invoke(CurrentBusiness $current): View
    {
        return view('dashboard', ['business' => $current->require()]);
    }
}
