<?php

namespace App\Http\Controllers\Platform;

use App\Actions\Businesses\OnboardShop;
use App\Actions\Businesses\UpdateBusinessDetails;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Business;
use App\Models\User;
use App\Support\BusinessTypes\BusinessTypeRegistry;
use App\Support\Tenancy\ShopRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class BusinessController extends Controller
{
    public function index(): View
    {
        $businesses = Business::query()->withCount('users')->latest()->get();
        $ownerIds = $businesses->mapWithKeys(fn (Business $b) => [
            $b->id => ShopRoles::forBusiness($b)->search('owner'),
        ]);
        $owners = User::whereKey($ownerIds->filter()->values())->get()->keyBy('id');

        return view('platform.businesses.index', [
            'businesses' => $businesses,
            'ownerEmails' => $ownerIds->map(fn ($id) => $id ? $owners->get($id)?->email : null),
            'deleted' => Business::onlyTrashed()->latest('deleted_at')->get(),
        ]);
    }

    public function create(BusinessTypeRegistry $types): View
    {
        return view('platform.businesses.create', ['types' => $types->all()]);
    }

    public function store(Request $request, OnboardShop $onboard, BusinessTypeRegistry $types): RedirectResponse
    {
        $isNewAccount = fn () => ! User::whereRaw('lower(email) = ?', [strtolower((string) $request->input('owner.email'))])->exists();

        $data = $request->validate([
            'shop.name' => ['required', 'string', 'max:255'],
            'shop.business_type' => ['required', Rule::in($types->keys())],
            'shop.gstin' => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Z0-9]{13}$/'],
            'shop.phone' => ['nullable', 'string', 'max:20'],
            'shop.accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'owner.name' => ['required', 'string', 'max:255'],
            'owner.email' => ['required', 'string', 'email', 'max:255'],
            'owner.password' => [Rule::requiredIf($isNewAccount), 'nullable', 'string', 'min:8', 'max:255'],
        ], [
            'shop.gstin.regex' => __('A GSTIN is 15 characters, starting with the 2-digit state code.'),
            'shop.accent_color.regex' => __('Pick a colour like #4f46e5.'),
        ]);

        $business = $onboard->handle($data['shop'], $data['owner']);

        return redirect()->route('platform.businesses.index')
            ->with('status', __(':name is ready. The owner can sign in now.', ['name' => $business->name]));
    }

    public function edit(Business $business): View
    {
        return view('platform.businesses.edit', ['business' => $business]);
    }

    public function update(UpdateSettingsRequest $request, Business $business): RedirectResponse
    {
        $data = $request->validated();
        app(UpdateBusinessDetails::class)->handle($business, $data);

        return redirect()->route('platform.businesses.index')->with('status', __(':name was saved.', ['name' => $business->name]));
    }

    public function destroy(Business $business): RedirectResponse
    {
        $business->delete();

        return redirect()->route('platform.businesses.index')
            ->with('status', __(':name was deleted. Its staff can no longer sign in to it. You can restore it below.', ['name' => $business->name]));
    }

    public function restore(Business $business): RedirectResponse
    {
        $business->restore();

        return redirect()->route('platform.businesses.index')->with('status', __(':name was restored.', ['name' => $business->name]));
    }

    public function enter(Request $request, Business $business): RedirectResponse
    {
        $request->session()->put('business_id', $business->id);

        return redirect()->route('dashboard');
    }
}
