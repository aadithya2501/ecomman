<?php

namespace App\Http\Controllers\Catalogue;

use App\Http\Controllers\Controller;
use App\Http\Responses\FormResponse;
use App\Models\Item;
use App\Models\Unit;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class UnitController extends Controller
{
    public function __construct(private CurrentBusiness $current) {}

    public function index(Request $request): View|JsonResponse
    {
        $table = $this->table($request);

        return $request->has('draw') ? $table->respond($request) : view('catalogue.units.index', [
            'columns' => $table->columnsForBrowser(['name' => __('Name'), 'code' => __('Code'), 'decimals' => __('Decimals'), 'actions' => '']),
            'page' => $table->page($request),
        ]);
    }

    public function create(): View
    {
        return view('catalogue.units.form', ['unit' => new Unit]);
    }

    public function edit(Unit $unit): View
    {
        return view('catalogue.units.form', ['unit' => $unit]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        Unit::create($this->validated($request));

        return FormResponse::done($request, __('Unit added.'), route('units.index'));
    }

    public function update(Request $request, Unit $unit): JsonResponse|RedirectResponse
    {
        $data = $this->validated($request, $unit);

        // Stock in this unit may already hold decimals; switching them off would misread it.
        if ($unit->allows_decimal && ! $data['allows_decimal'] && Item::where('unit_id', $unit->id)->exists()) {
            $message = __('Items are counted in this unit, so decimals must stay on. Make a new unit for whole numbers instead.');

            return $request->expectsJson()
                ? response()->json(['message' => $message, 'errors' => ['allows_decimal' => [$message]]], 422)
                : back()->withErrors(['allows_decimal' => $message]);
        }

        $unit->update($data);

        return FormResponse::done($request, __('Unit saved.'), route('units.index'));
    }

    public function destroy(Request $request, Unit $unit): JsonResponse|RedirectResponse
    {
        // Deleted items count too: restoring one must find its unit.
        $used = Item::withTrashed()->where(fn ($q) => $q->where('unit_id', $unit->id)->orWhere('alt_unit_id', $unit->id))->count();

        if ($used > 0) {
            return FormResponse::refused($request, __('This is used by :count items. Move them first.', ['count' => $used]));
        }

        $unit->delete();

        return FormResponse::done($request, __('Unit deleted.'), route('units.index'));
    }

    public function restore(Request $request, Unit $unit): JsonResponse|RedirectResponse
    {
        $unit->restore();

        return FormResponse::done($request, __('Unit restored.'), route('units.index'));
    }

    private function table(Request $request): DataTable
    {
        $query = $request->input('status') === 'deleted' ? Unit::onlyTrashed() : Unit::query();

        return DataTable::of($query, [
            'name' => ['render' => fn (Unit $u) => e($u->name), 'sort' => 'name'],
            'code' => ['render' => fn (Unit $u) => '<span class="font-mono">'.e($u->code).'</span>', 'sort' => 'code'],
            'decimals' => ['render' => fn (Unit $u) => $u->allows_decimal ? e(__('Yes')) : e(__('No')), 'sort' => 'allows_decimal'],
            'actions' => ['render' => fn (Unit $u) => view('partials.row-actions', $u->trashed()
                ? ['restore' => route('units.restore', $u)]
                : ['edit' => route('units.edit', $u), 'delete' => route('units.destroy', $u)])->render(), 'class' => 'text-right'],
        ], ['name', 'code']);
    }

    /** @return array{name: string, code: string, allows_decimal: bool} */
    private function validated(Request $request, ?Unit $unit = null): array
    {
        $request->merge(['code' => strtolower(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'code' => ['required', 'regex:/^[a-z][a-z0-9]{0,11}$/',
                Rule::unique('units', 'code')->where('business_id', $this->current->id())->ignore($unit)],
        ], [
            'code.regex' => __('Use a short code of letters and numbers, like pcs or m.'),
            'code.unique' => __('This code is already used, possibly by a deleted unit. Restore it from the Deleted list.'),
        ]);

        return [...$data, 'allows_decimal' => $request->boolean('allows_decimal')];
    }
}
