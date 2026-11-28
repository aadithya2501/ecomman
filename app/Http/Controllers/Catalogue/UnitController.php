<?php

namespace App\Http\Controllers\Catalogue;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Unit;
use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class UnitController extends Controller
{
    public function __construct(private CurrentBusiness $current) {}

    public function index(): View
    {
        return view('catalogue.units.index', [
            'units' => Unit::orderBy('name')->get(),
            'deleted' => Unit::onlyTrashed()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Unit::create($this->validated($request));

        return redirect()->route('units.index')->with('status', __('Unit added.'));
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        $data = $this->validated($request, $unit);

        // Stock in this unit may already hold decimals; switching them off would misread it.
        if ($unit->allows_decimal && ! $data['allows_decimal'] && Item::where('unit_id', $unit->id)->exists()) {
            return back()->withErrors(['allows_decimal' => __('Items are counted in this unit, so decimals must stay on. Make a new unit for whole numbers instead.')]);
        }

        $unit->update($data);

        return redirect()->route('units.index')->with('status', __('Unit saved.'));
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        // Deleted items count too: restoring one must find its unit.
        $used = Item::withTrashed()->where(fn ($q) => $q->where('unit_id', $unit->id)->orWhere('alt_unit_id', $unit->id))->count();

        if ($used > 0) {
            return back()->with('error', __('This is used by :count items. Move them first.', ['count' => $used]));
        }

        $unit->delete();

        return redirect()->route('units.index')->with('status', __('Unit deleted.'));
    }

    public function restore(Unit $unit): RedirectResponse
    {
        $unit->restore();

        return redirect()->route('units.index')->with('status', __('Unit restored.'));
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
