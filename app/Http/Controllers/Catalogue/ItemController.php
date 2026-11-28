<?php

namespace App\Http\Controllers\Catalogue;

use App\Actions\Catalogue\SaveItem;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveItemRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\Unit;
use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ItemController extends Controller
{
    public function __construct(private CurrentBusiness $current) {}

    public function index(Request $request): View
    {
        $query = Item::query()->with(['unit', 'category'])->orderBy('name');

        if (filled($q = trim((string) $request->query('q')))) {
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
            $query->where(fn ($w) => $w->whereRaw("name LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("sku LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("barcode LIKE ? ESCAPE '!'", [$like]));
        }

        if (filled($request->query('category_id'))) {
            $query->where('category_id', (int) $request->query('category_id'));
        }

        match ($request->query('status')) {
            'deleted' => $query->onlyTrashed(),
            'inactive' => $query->where('is_active', false),
            'needs_price' => $query->whereNull('sale_price_paise'),
            'all' => null,
            default => $query->where('is_active', true),
        };

        return view('catalogue.items.index', [
            'items' => $query->paginate(50)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('catalogue.items.create', $this->formData(new Item(['gst_rate_bp' => 1800])));
    }

    public function store(SaveItemRequest $request, SaveItem $save): RedirectResponse
    {
        $item = $save->handle($request->validated(), $request->user());

        return redirect()->route('items.show', $item)->with('status', __(':name was added.', ['name' => $item->name]));
    }

    public function show(Item $item): View
    {
        return view('catalogue.items.show', [
            'item' => $item->load(['unit', 'altUnit', 'category']),
            'business' => $this->current->require(),
            'movements' => $item->movements()->with('user')->latest('id')->paginate(25),
            'serials' => $item->track_serials ? $item->serials()->orderByRaw("status = 'in_stock' desc")->latest('id')->limit(200)->get() : collect(),
        ]);
    }

    public function edit(Item $item): View
    {
        return view('catalogue.items.edit', $this->formData($item));
    }

    public function update(SaveItemRequest $request, Item $item, SaveItem $save): RedirectResponse
    {
        $save->handle($request->validated(), $request->user(), $item);

        return redirect()->route('items.show', $item)->with('status', __(':name was saved.', ['name' => $item->name]));
    }

    public function destroy(Item $item): RedirectResponse
    {
        $item->delete();

        return redirect()->route('items.index')->with('status', __(':name was deleted. You can restore it from Deleted items.', ['name' => $item->name]));
    }

    public function restore(Item $item): RedirectResponse
    {
        $item->restore();

        return redirect()->route('items.show', $item)->with('status', __(':name was restored.', ['name' => $item->name]));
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
