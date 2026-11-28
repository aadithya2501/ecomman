<?php

namespace App\Http\Controllers\Catalogue;

use App\Actions\Catalogue\SaveItem;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveItemRequest;
use App\Http\Responses\FormResponse;
use App\Models\Category;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Support\DataTables\DataTable;
use App\Support\Money;
use App\Support\Quantity;
use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ItemController extends Controller
{
    public function __construct(private CurrentBusiness $current) {}

    public function index(Request $request): View|JsonResponse
    {
        // An old-style ?q= link still searches the first page.
        if ($request->filled('q') && ! $request->has('search')) {
            $request->merge(['search' => ['value' => (string) $request->query('q')]]);
        }

        $table = $this->table($request);

        return $request->has('draw') ? $table->respond($request) : view('catalogue.items.index', [
            'columns' => $table->columnsForBrowser(['item' => __('Item'), 'category' => __('Category'), 'stock' => __('Stock'), 'price' => __('Price'), 'actions' => '']),
            'page' => $table->page($request),
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /** Stock history of one item, newest first. */
    public function movements(Request $request, Item $item): JsonResponse
    {
        return $this->movementsTable($item)->respond($request);
    }

    public function create(): View
    {
        return view('catalogue.items.create', $this->formData(new Item(['gst_rate_bp' => 1800])));
    }

    public function store(SaveItemRequest $request, SaveItem $save): JsonResponse|RedirectResponse
    {
        $item = $save->handle($request->validated(), $request->user());

        return FormResponse::done($request, __(':name was added.', ['name' => $item->name]), route('items.show', $item));
    }

    public function show(Request $request, Item $item): View
    {
        $history = $this->movementsTable($item);

        return view('catalogue.items.show', [
            'item' => $item->load(['unit', 'altUnit', 'category']),
            'business' => $this->current->require(),
            'historyColumns' => $history->columnsForBrowser(['when' => __('When'), 'change' => __('Change'), 'quantity' => __('Quantity'), 'balance' => __('Balance'), 'by' => __('By')]),
            'historyPage' => $history->page($request),
            'serials' => $item->track_serials ? $item->serials()->orderByRaw("status = 'in_stock' desc")->latest('id')->limit(200)->get() : collect(),
        ]);
    }

    public function edit(Item $item): View
    {
        return view('catalogue.items.edit', $this->formData($item));
    }

    public function update(SaveItemRequest $request, Item $item, SaveItem $save): JsonResponse|RedirectResponse
    {
        $save->handle($request->validated(), $request->user(), $item);

        return FormResponse::done($request, __(':name was saved.', ['name' => $item->name]), route('items.show', $item));
    }

    public function destroy(Request $request, Item $item): JsonResponse|RedirectResponse
    {
        $item->delete();

        return FormResponse::done($request, __(':name was deleted. You can restore it from Deleted items.', ['name' => $item->name]), route('items.index'));
    }

    public function restore(Request $request, Item $item): JsonResponse|RedirectResponse
    {
        $item->restore();

        return FormResponse::done($request, __(':name was restored.', ['name' => $item->name]), route('items.show', $item));
    }

    private function table(Request $request): DataTable
    {
        $user = $request->user();
        $query = Item::query()->with(['unit', 'category']);

        match ($request->input('status')) {
            'deleted' => $user->can('items.manage') ? $query->onlyTrashed() : $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            'needs_price' => $query->whereNull('sale_price_paise'),
            'all' => null,
            default => $query->where('is_active', true),
        };

        if (filled($request->input('category_id'))) {
            $query->where('category_id', (int) $request->input('category_id'));
        }

        $canManage = $user->can('items.manage');

        return DataTable::of($query, [
            'item' => ['sort' => 'items.name', 'render' => fn (Item $i) => $i->trashed()
                ? '<span class="font-medium text-zinc-500">'.e($i->name).'</span><p class="text-xs text-zinc-500">'.e($i->sku).'</p>'
                : '<a href="'.e(route('items.show', $i)).'" class="font-medium hover:text-accent">'.e($i->name).'</a>'
                    .'<p class="text-xs text-zinc-500 dark:text-zinc-400">'.e($i->sku).($i->is_active ? '' : ' · '.e(__('Inactive'))).'</p>'],
            'category' => ['sort' => Category::select('name')->whereColumn('categories.id', 'items.category_id'),
                'render' => fn (Item $i) => e($i->category?->name ?? '—'), 'class' => 'text-zinc-600 dark:text-zinc-400'],
            'stock' => ['sort' => 'items.stock_qty_milli', 'class' => 'text-right tabular-nums whitespace-nowrap', 'render' => function (Item $i) {
                $tone = $i->stock_qty_milli < 0 ? 'text-red-600 dark:text-red-400' : ($i->isLowStock() ? 'text-amber-600 dark:text-amber-400' : '');

                return '<span class="'.$tone.'">'.e(Quantity::format($i->stock_qty_milli)).'</span> <span class="text-zinc-400">'.e($i->unit->code).'</span>';
            }],
            'price' => ['sort' => 'items.sale_price_paise', 'class' => 'text-right tabular-nums whitespace-nowrap', 'render' => fn (Item $i) => $i->needsPrice()
                ? '<span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">'.e(__('Price needed')).'</span>'
                : e(Money::format($i->sale_price_paise))],
            'actions' => ['class' => 'text-right', 'render' => fn (Item $i) => view('partials.row-actions', match (true) {
                $i->trashed() => $canManage ? ['restore' => route('items.restore', $i)] : [],
                $canManage => ['view' => route('items.show', $i), 'edit' => route('items.edit', $i), 'editSize' => 'drawer',
                    'delete' => route('items.destroy', $i), 'deleteConfirm' => __('Delete :name? Its stock history is kept and you can restore it later.', ['name' => $i->name])],
                default => ['view' => route('items.show', $i)],
            })->render()],
        ], ['items.name', 'items.sku', 'items.barcode'])->defaultOrder('item');
    }

    private function movementsTable(Item $item): DataTable
    {
        $unit = $item->unit->code;

        return DataTable::of($item->movements()->getQuery()->with('user'), [
            'when' => ['sort' => 'stock_movements.id', 'class' => 'whitespace-nowrap text-zinc-500', 'render' => fn (StockMovement $m) => e($m->created_at?->format('j M Y, g:i a'))],
            'change' => ['render' => fn (StockMovement $m) => '<span class="font-medium">'.e($m->type->label()).'</span>'
                .($m->reason ? ' <span class="text-zinc-500">· '.e($m->reason->label()).'</span>' : '')
                .($m->note ? '<p class="text-xs text-zinc-500">'.e($m->note).'</p>' : '')],
            'quantity' => ['class' => 'text-right tabular-nums whitespace-nowrap', 'render' => fn (StockMovement $m) => '<span class="'.($m->quantity_milli > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400').'">'
                .($m->quantity_milli > 0 ? '+' : '').e(Quantity::format($m->quantity_milli)).' '.e($unit).'</span>'],
            'balance' => ['class' => 'text-right tabular-nums', 'render' => fn (StockMovement $m) => e(Quantity::format($m->balance_after_milli))],
            'by' => ['class' => 'text-zinc-500', 'render' => fn (StockMovement $m) => e($m->user?->name ?? '—')],
        ])->defaultOrder('when', 'desc');
    }

    private function formData(Item $item): array
    {
        return [
            'item' => $item,
            'units' => Unit::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'business' => $this->current->require(),
        ];
    }
}
