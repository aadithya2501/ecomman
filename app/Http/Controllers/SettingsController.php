<?php

namespace App\Http\Controllers;

use App\Actions\Businesses\UpdateBusinessDetails;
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

        app(UpdateBusinessDetails::class)->handle($business, $data);

        return redirect()->route('settings.edit')->with('status', __('Settings saved.'));
    }
}
