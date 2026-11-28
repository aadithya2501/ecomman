@extends('layouts.app')

@section('title', $item->name)

@php
    use App\Support\GstRate;
    use App\Support\Money;
    use App\Support\Quantity;
@endphp

@section('fill', '1')

@section('content')
    <div data-reload-on-save class="hidden"></div>
    <a href="{{ route('items.index') }}" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white"><x-heroicon-m-arrow-left class="size-4" />{{ __('Items') }}</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">{{ $item->name }}</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                {{ $item->sku }}@if ($item->barcode) · {{ $item->barcode }}@endif @if ($item->category) · {{ $item->category->name }}@endif
                @unless ($item->is_active) · <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ __('Inactive') }}</span>@endunless
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('stock.receive')<x-button :href="route('stock.in.create', $item)" variant="secondary" data-modal><x-heroicon-m-arrow-down-tray class="size-4" />{{ __('Stock in') }}</x-button>@endcan
            @can('stock.adjust')<x-button :href="route('stock.adjust.create', $item)" variant="secondary" data-modal><x-heroicon-m-adjustments-horizontal class="size-4" />{{ __('Adjust') }}</x-button>@endcan
            @can('items.manage')
                <x-button :href="route('items.edit', $item)" variant="secondary" data-modal data-modal-size="drawer"><x-heroicon-m-pencil-square class="size-4" />{{ __('Edit') }}</x-button>
                <form method="POST" action="{{ route('items.destroy', $item) }}" data-confirm="{{ __('Delete :name? Its stock history is kept and you can restore it later.', ['name' => $item->name]) }}">
                    @csrf @method('DELETE') @businessField
                    <x-button variant="secondary" class="text-red-600 dark:text-red-400"><x-heroicon-m-trash class="size-4" />{{ __('Delete') }}</x-button>
                </form>
            @endcan
        </div>
    </div>

    <div class="mt-6 grid shrink-0 gap-4 lg:grid-cols-3">
        <x-card class="p-5">
            <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ __('In stock') }}</p>
            <p @class(['mt-2 text-3xl font-semibold tabular-nums tracking-tight', 'text-red-600 dark:text-red-400' => $item->stock_qty_milli < 0, 'text-amber-600 dark:text-amber-400' => $item->stock_qty_milli >= 0 && $item->isLowStock()])>
                {{ Quantity::format($item->stock_qty_milli) }} <span class="text-base font-medium text-zinc-400">{{ $item->unit->code }}</span>
            </p>
            @if ($item->altUnit && $item->alt_unit_factor_milli)
                <p class="mt-1 text-xs text-zinc-500">{{ __('1 :alt = :n :base', ['alt' => $item->altUnit->code, 'n' => Quantity::format($item->alt_unit_factor_milli), 'base' => $item->unit->code]) }}</p>
            @endif
            @if ($item->reorder_level_milli !== null)
                <p class="mt-1 text-xs text-zinc-500">{{ __('Reorder at :qty', ['qty' => Quantity::format($item->reorder_level_milli).' '.$item->unit->code]) }}</p>
            @endif
        </x-card>

        <x-card class="p-5 lg:col-span-2">
            <dl class="grid grid-cols-2 gap-x-6 gap-y-4 text-sm sm:grid-cols-3">
                <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('Sale price') }}</dt>
                    <dd class="mt-1 font-medium tabular-nums">@if ($item->needsPrice())<span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">{{ __('Price needed') }}</span>@else{{ Money::format($item->sale_price_paise) }}@endif</dd></div>
                <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('MRP') }}</dt><dd class="mt-1 font-medium tabular-nums">{{ Money::format($item->mrp_paise) }}</dd></div>
                @if ($business->hasFeature('trade_price'))
                    <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('Trade price') }}</dt><dd class="mt-1 font-medium tabular-nums">{{ Money::format($item->trade_price_paise) }}</dd></div>
                @endif
                @can('view-cost')
                    <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('Cost price') }}</dt><dd class="mt-1 font-medium tabular-nums">{{ Money::format($item->cost_price_paise) }}</dd></div>
                @endcan
                <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('GST') }}</dt><dd class="mt-1 font-medium">{{ GstRate::label($item->gst_rate_bp) }}</dd></div>
                <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('HSN code') }}</dt><dd class="mt-1 font-medium">{{ $item->hsn_code ?? '—' }}</dd></div>
                @if ($business->hasFeature('warranty') && $item->warranty_months)
                    <div><dt class="text-zinc-500 dark:text-zinc-400">{{ __('Warranty') }}</dt><dd class="mt-1 font-medium">{{ trans_choice(':count month|:count months', $item->warranty_months, ['count' => $item->warranty_months]) }}</dd></div>
                @endif
            </dl>
        </x-card>
    </div>

    @can('stock.view')
        @if ($item->track_serials)
            @include('catalogue.items._serials')
        @endif
        <div class="mt-6 flex min-h-[18rem] flex-1 flex-col">
            <h3 class="mb-2 text-sm font-semibold">{{ __('Stock history') }}</h3>
            <x-data-table :source="route('items.movements', $item)" :columns="$historyColumns" :page="$historyPage" :order="[[0, 'desc']]" :empty="__('No stock changes yet.')" />
        </div>
    @endcan
@endsection
