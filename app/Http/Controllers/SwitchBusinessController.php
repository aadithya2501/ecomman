<?php

namespace App\Http\Controllers;

use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SwitchBusinessController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(['business_id' => ['required', 'integer']]);
        $business = Business::find($data['business_id']);

        abort_unless($business && $request->user()->canAccessBusiness($business), 403);

        $request->session()->put('business_id', $business->id);

        return redirect()->route('dashboard')
            ->with('status', __('Switched to :name', ['name' => $business->name]));
    }
}
