<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class SettingsController extends Controller
{
    public function edit(CurrentBusiness $current): View
    {
        return view('settings.edit', ['business' => $current->require()]);
    }

    public function update(UpdateSettingsRequest $request, CurrentBusiness $current): RedirectResponse
    {
        $business = $current->require();
        $data = $request->validated();

        $business->update([
            'name' => $data['name'],
            'gstin' => $data['gstin'] ?? null,
            'state_code' => $data['state_code'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'accent_color' => $data['accent_color'],
            'settings' => [...($business->settings ?? []), 'features' => array_values(array_unique($data['features'] ?? []))],
        ]);

        return redirect()->route('settings.edit')->with('status', __('Settings saved.'));
    }
}
