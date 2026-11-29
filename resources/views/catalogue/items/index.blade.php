@extends('layouts.app')

@section('title', __('Items'))
@section('fill', '1')

@section('content')
    @php($canManage = auth()->user()->can('items.manage'))
    <x-table-toolbar :title="__('Items')" :add-url="$canManage ? route('items.create') : null" :add-label="__('Add item')" add-size="drawer"
                     :search-placeholder="__('Search by name, SKU or barcode')">
        <x-table-filter name="category_id" :aria-label="__('Category')" :options="['' => __('All categories')] + $categories->all()" />
        <x-table-filter name="status" :aria-label="__('Status')" :options="array_filter([
            '' => __('Active'), 'needs_price' => __('Price needed'), 'inactive' => __('Inactive'), 'all' => __('All items'),
            'deleted' => $canManage ? __('Deleted items') : null,
        ])" />
        @if ($canManage)
            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-button aria-expanded="false" class="inline-flex items-center gap-1.5 rounded-xl bg-surface px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm ring-1 ring-zinc-300 hover:bg-zinc-50 dark:bg-zinc-900 dark:text-zinc-200 dark:ring-zinc-700 dark:hover:bg-white/5">
                    {{ __('More') }}<x-heroicon-m-chevron-down class="size-4" />
                </button>
                <div data-dropdown-menu hidden class="absolute right-0 z-20 mt-2 w-48 rounded-xl bg-surface p-1 shadow-lg ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10">
                    <a href="{{ route('units.index') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-zinc-100 dark:hover:bg-white/5">{{ __('Units') }}</a>
                    <a href="{{ route('categories.index') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-zinc-100 dark:hover:bg-white/5">{{ __('Categories') }}</a>
                    @can('prices.edit')
                        <a href="{{ route('items.import.create') }}" data-modal data-modal-size="lg" class="block rounded-lg px-3 py-2 text-sm hover:bg-zinc-100 dark:hover:bg-white/5">{{ __('Import from spreadsheet') }}</a>
                    @endcan
                </div>
            </div>
        @endif
    </x-table-toolbar>
    <x-data-table :source="route('items.index')" :columns="$columns" :page="$page" :empty="__('No items match.')" />
@endsection
