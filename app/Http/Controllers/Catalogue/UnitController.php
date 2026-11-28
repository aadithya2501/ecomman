<?php

namespace App\Http\Controllers\Catalogue;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class UnitController extends Controller
{
    public function __construct(private CurrentBusiness $current) {}

    public function index(): View
    {
        return view('catalogue.units.index', ['units' => Unit::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Unit::create($this->validated($request));

        return redirect()->route('units.index')->with('status', __('Unit added.'));
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        $unit->update($this->validated($request, $unit));

        return redirect()->route('units.index')->with('status', __('Unit saved.'));
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        $used = Schema::hasTable('items')
            ? DB::table('items')->where('unit_id', $unit->id)->orWhere('alt_unit_id', $unit->id)->count()
            : 0;

        if ($used > 0) {
            return back()->with('error', __('This is used by :count items. Move them first.', ['count' => $used]));
        }

        $unit->delete();

        return redirect()->route('units.index')->with('status', __('Unit deleted.'));
    }

    /** @return array{name: string, code: string, allows_decimal: bool} */
    private function validated(Request $request, ?Unit $unit = null): array
    {
        $request->merge(['code' => strtolower(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'code' => ['required', 'regex:/^[a-z][a-z0-9]{0,11}$/',
                Rule::unique('units', 'code')->where('business_id', $this->current->id())->ignore($unit)],
        ], ['code.regex' => __('Use a short code of letters and numbers, like pcs or m.')]);

        return [...$data, 'allows_decimal' => $request->boolean('allows_decimal')];
    }
}
