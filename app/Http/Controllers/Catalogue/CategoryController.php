<?php

namespace App\Http\Controllers\Catalogue;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Category;
use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class CategoryController extends Controller
{
    public function __construct(private CurrentBusiness $current) {}

    public function index(): View
    {
        return view('catalogue.categories.index', [
            'categories' => Category::orderBy('name')->get(),
            'deleted' => Category::onlyTrashed()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Category::create($this->validated($request));

        return redirect()->route('categories.index')->with('status', __('Category added.'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return redirect()->route('categories.index')->with('status', __('Category saved.'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        $used = Item::withTrashed()->where('category_id', $category->id)->count();

        if ($used > 0) {
            return back()->with('error', __('This is used by :count items. Move them first.', ['count' => $used]));
        }

        $category->delete();

        return redirect()->route('categories.index')->with('status', __('Category deleted.'));
    }

    public function restore(Category $category): RedirectResponse
    {
        $category->restore();

        return redirect()->route('categories.index')->with('status', __('Category restored.'));
    }

    /** @return array{name: string} */
    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80',
                Rule::unique('categories', 'name')->where('business_id', $this->current->id())->ignore($category)],
        ], ['name.unique' => __('This name is already used, possibly by a deleted category. Restore it from the Deleted list.')]);
    }
}
