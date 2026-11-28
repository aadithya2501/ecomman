@extends('layouts.app')

@section('title', __('Items'))

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">{{ __('Items') }}</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ trans_choice(':count item|:count items', $items->total(), ['count' => $items->total()]) }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('items.manage')
                <x-button :href="route('units.index')" variant="secondary">{{ __('Units') }}</x-button>
                <x-button :href="route('categories.index')" variant="secondary">{{ __('Categories') }}</x-button>
                @if (Route::has('items.import.create'))
                    @can('prices.edit')<x-button :href="route('items.import.create')" variant="secondary"><x-heroicon-m-arrow-up-tray class="size-4" />{{ __('Import') }}</x-button>@endcan
                @endif
                <x-button :href="route('items.create')"><x-heroicon-m-plus class="size-4" />{{ __('Add item') }}</x-button>
            @endcan
        </div>
    </div>

    <form method="GET" class="mb-4 flex flex-col gap-2 sm:flex-row">
        <label class="relative flex-1">
            <x-heroicon-m-magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
            <span class="sr-only">{{ __('Search items') }}</span>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search by name, SKU or barcode') }}"
                   class="block w-full rounded-xl border-0 bg-surface py-2.5 pl-9 pr-3 text-sm shadow-sm ring-1 ring-zinc-200 placeholder:text-zinc-400 focus:ring-2 focus:ring-accent dark:bg-zinc-900 dark:ring-white/10">
        </label>
        <select name="category_id" aria-label="{{ __('Category') }}" onchange="this.form.submit()"
                class="rounded-xl border-0 bg-surface py-2.5 pl-3 pr-8 text-sm shadow-sm ring-1 ring-zinc-200 focus:ring-2 focus:ring-accent dark:bg-zinc-900 dark:ring-white/10">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="{{ __('Status') }}" onchange="this.form.submit()"
                class="rounded-xl border-0 bg-surface py-2.5 pl-3 pr-8 text-sm shadow-sm ring-1 ring-zinc-200 focus:ring-2 focus:ring-accent dark:bg-zinc-900 dark:ring-white/10">
            <option value="">{{ __('Active') }}</option>
            <option value="needs_price" @selected(request('status') === 'needs_price')>{{ __('Price needed') }}</option>
            <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option>
            <option value="all" @selected(request('status') === 'all')>{{ __('All items') }}</option>
            @can('items.manage')<option value="deleted" @selected(request('status') === 'deleted')>{{ __('Deleted items') }}</option>@endcan
        </select>
    </form>

    <x-card class="overflow-hidden">
        @if ($items->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-accent/10 text-accent"><x-heroicon-o-cube class="size-6" /></span>
                <p class="mt-4 text-sm font-medium">{{ request()->hasAny(['q', 'category_id', 'status']) ? __('No items match.') : __('No items yet.') }}</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-100 text-xs font-medium uppercase tracking-wide text-zinc-500 dark:border-white/5 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 py-3">{{ __('Item') }}</th>
                            <th class="hidden px-5 py-3 md:table-cell">{{ __('Category') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Stock') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Price') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-white/5">
                        @foreach ($items as $item)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-white/[0.03]">
                                <td class="px-5 py-3">
                                    @if ($item->trashed())
                                        <span class="font-medium text-zinc-500">{{ $item->name }}</span>
                                    @else
                                        <a href="{{ route('items.show', $item) }}" class="font-medium hover:text-accent">{{ $item->name }}</a>
                                    @endif
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $item->sku }}@if (! $item->is_active) · {{ __('Inactive') }}@endif</p>
                                </td>
                                <td class="hidden px-5 py-3 text-zinc-600 md:table-cell dark:text-zinc-400">{{ $item->category?->name ?? '—' }}</td>
                                <td @class(['px-5 py-3 text-right tabular-nums', 'text-red-600 dark:text-red-400' => $item->stock_qty_milli < 0, 'text-amber-600 dark:text-amber-400' => $item->stock_qty_milli >= 0 && $item->isLowStock()])>
                                    {{ \App\Support\Quantity::format($item->stock_qty_milli) }} <span class="text-zinc-400">{{ $item->unit->code }}</span>
                                </td>
                                <td class="px-5 py-3 text-right tabular-nums">
                                    @if ($item->trashed())
                                        <form method="POST" action="{{ route('items.restore', $item) }}">@csrf @businessField
                                            <button class="rounded-lg px-2.5 py-1 text-sm font-medium text-accent hover:bg-accent/10">{{ __('Restore') }}</button>
                                        </form>
                                    @elseif ($item->needsPrice())
                                        <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">{{ __('Price needed') }}</span>
                                    @else
                                        {{ \App\Support\Money::format($item->sale_price_paise) }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <div class="mt-4">{{ $items->links() }}</div>
@endsection
