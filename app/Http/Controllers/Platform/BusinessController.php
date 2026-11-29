<?php

namespace App\Http\Controllers\Platform;

use App\Actions\Businesses\OnboardShop;
use App\Actions\Businesses\UpdateBusinessDetails;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Http\Responses\FormResponse;
use App\Models\Business;
use App\Models\User;
use App\Support\BusinessTypes\BusinessTypeRegistry;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\ShopRoles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class BusinessController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $table = $this->table($request);

        return $request->has('draw') ? $table->respond($request) : view('platform.businesses.index', [
            'columns' => $table->columnsForBrowser(['shop' => __('Shop'), 'owner' => __('Owner'), 'people' => __('People'), 'added' => __('Added'), 'actions' => '']),
            'page' => $table->page($request),
        ]);
    }

    private function table(Request $request): DataTable
    {
        $deleted = $request->input('status') === 'deleted';
        $query = ($deleted ? Business::onlyTrashed() : Business::query())->withCount('users');

        return DataTable::of($query, [
            'shop' => ['sort' => 'businesses.name', 'render' => fn (Business $b) => '<div class="flex items-center gap-3">'
                .'<span class="grid size-9 shrink-0 place-items-center rounded-xl text-sm font-semibold text-white" style="background: '.e($b->accent_color).'">'.e(mb_strtoupper(mb_substr($b->name, 0, 1))).'</span>'
                .'<div class="min-w-0"><p class="truncate font-medium">'.e($b->name).'</p><p class="truncate text-xs text-zinc-500">'.e(__($b->type()->label)).'</p></div></div>'],
            'owner' => ['render' => function (Business $b) {
                $ownerId = ShopRoles::activeOwnerIds($b)[0] ?? null;

                return e($ownerId ? (User::find($ownerId)?->email ?? '—') : __('No owner'));
            }, 'class' => 'text-zinc-600 dark:text-zinc-400'],
            'people' => ['sort' => 'users_count', 'class' => 'text-right tabular-nums', 'render' => fn (Business $b) => e((string) $b->users_count)],
            'added' => ['sort' => 'businesses.created_at', 'class' => 'whitespace-nowrap text-zinc-500', 'render' => fn (Business $b) => e($b->created_at?->format('j M Y'))],
            'actions' => ['class' => 'text-right', 'render' => fn (Business $b) => $deleted
                ? view('partials.row-actions', ['restore' => route('platform.businesses.restore', $b->id)])->render()
                : view('partials.row-actions', [
                    'edit' => route('platform.businesses.edit', $b), 'editSize' => 'drawer',
                    'extra' => '<form method="POST" action="'.e(route('platform.businesses.enter', $b)).'" class="contents">'.csrf_field()
                        .'<button class="rounded-lg px-2.5 py-1 text-sm font-medium text-accent hover:bg-accent/10">'.e(__('Enter')).'</button></form>',
                    'delete' => route('platform.businesses.destroy', $b),
                    'deleteConfirm' => __('Delete :name? Its staff will be signed out of it.', ['name' => $b->name]),
                ])->render()],
        ], ['businesses.name'])->defaultOrder('added', 'desc');
    }

    public function create(BusinessTypeRegistry $types): View
    {
        return view('platform.businesses.create', ['types' => $types->all()]);
    }

    public function store(Request $request, OnboardShop $onboard, BusinessTypeRegistry $types): JsonResponse|RedirectResponse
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

        return FormResponse::done($request, __(':name is ready. The owner can sign in now.', ['name' => $business->name]), route('platform.businesses.index'));
    }

    public function edit(Business $business): View
    {
        return view('platform.businesses.edit', ['business' => $business]);
    }

    public function update(UpdateSettingsRequest $request, Business $business): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        app(UpdateBusinessDetails::class)->handle($business, $data);

        return FormResponse::done($request, __(':name was saved.', ['name' => $business->name]), route('platform.businesses.index'));
    }

    public function destroy(Request $request, Business $business): JsonResponse|RedirectResponse
    {
        $business->delete();

        return FormResponse::done($request, __(':name was deleted. Its staff can no longer sign in to it. You can restore it from Deleted shops.', ['name' => $business->name]), route('platform.businesses.index'));
    }

    public function restore(Request $request, Business $business): JsonResponse|RedirectResponse
    {
        $business->restore();

        return FormResponse::done($request, __(':name was restored.', ['name' => $business->name]), route('platform.businesses.index'));
    }

    public function enter(Request $request, Business $business): RedirectResponse
    {
        $request->session()->put('business_id', $business->id);

        return redirect()->route('dashboard');
    }
}
