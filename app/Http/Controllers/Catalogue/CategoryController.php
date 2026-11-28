<?php

namespace App\Http\Controllers\Catalogue;

use App\Http\Controllers\Controller;
use App\Http\Responses\FormResponse;
use App\Models\Category;
use App\Models\Item;
use App\Support\DataTables\DataTable;
use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class CategoryController extends Controller
{
    public function __construct(private CurrentBusiness $current) {}

    public function index(Request $request): View|JsonResponse
    {
        $table = $this->table($request);

        return $request->has('draw') ? $table->respond($request) : view('catalogue.categories.index', [
            'columns' => $table->columnsForBrowser(['name' => __('Name'), 'items' => __('Items'), 'actions' => '']),
            'page' => $table->page($request),
        ]);
    }

    public function create(): View
    {
        return view('catalogue.categories.form', ['category' => new Category]);
    }

    public function edit(Category $category): View
    {
        return view('catalogue.categories.form', ['category' => $category]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        Category::create($this->validated($request));

        return FormResponse::done($request, __('Category added.'), route('categories.index'));
    }

    public function update(Request $request, Category $category): JsonResponse|RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return FormResponse::done($request, __('Category saved.'), route('categories.index'));
    }

    public function destroy(Request $request, Category $category): JsonResponse|RedirectResponse
    {
        $used = Item::withTrashed()->where('category_id', $category->id)->count();

        if ($used > 0) {
            return FormResponse::refused($request, __('This is used by :count items. Move them first.', ['count' => $used]));
        }

        $category->delete();

        return FormResponse::done($request, __('Category deleted.'), route('categories.index'));
    }

    public function restore(Request $request, Category $category): JsonResponse|RedirectResponse
    {
        $category->restore();

        return FormResponse::done($request, __('Category restored.'), route('categories.index'));
    }

    private function table(Request $request): DataTable
    {
        $query = ($request->input('status') === 'deleted' ? Category::onlyTrashed() : Category::query())->withCount('items');

        return DataTable::of($query, [
            'name' => ['render' => fn (Category $c) => e($c->name), 'sort' => 'name'],
            'items' => ['render' => fn (Category $c) => e((string) $c->items_count), 'sort' => 'items_count', 'class' => 'text-right tabular-nums'],
            'actions' => ['render' => fn (Category $c) => view('partials.row-actions', $c->trashed()
                ? ['restore' => route('categories.restore', $c)]
                : ['edit' => route('categories.edit', $c), 'delete' => route('categories.destroy', $c)])->render(), 'class' => 'text-right'],
        ], ['name']);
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
