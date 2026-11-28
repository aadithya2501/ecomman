@extends('layouts.app')

@section('title', __('Low stock'))

@php use App\Support\Quantity; @endphp

@section('content')
    <div class="mb-6">
        <h2 class="text-xl font-semibold tracking-tight">{{ __('Low stock') }}</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Items at or below their reorder level. The furthest below are at the top.') }}</p>
    </div>

    <x-card class="overflow-hidden">
        @if ($items->isEmpty())
            <div class="px-6 py-16 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400"><x-heroicon-o-check-badge class="size-6" /></span>
                <p class="mt-4 text-sm font-medium">{{ __('Nothing is running low.') }}</p>
                <p class="mt-1 text-sm text-zinc-500">{{ __('Set a reorder level on items to see them here when they run low.') }}</p>
            </div>
        @else
            <ul role="list" class="divide-y divide-zinc-100 dark:divide-white/5">
                @foreach ($items as $item)
                    <li class="flex items-center gap-4 px-5 py-3.5">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('items.show', $item) }}" class="truncate text-sm font-medium hover:text-accent">{{ $item->name }}</a>
                            <p class="text-xs text-zinc-500">{{ __('Reorder at :qty', ['qty' => Quantity::format($item->reorder_level_milli).' '.$item->unit->code]) }}</p>
                        </div>
                        <p @class(['text-right text-sm font-semibold tabular-nums', 'text-red-600 dark:text-red-400' => $item->stock_qty_milli < 0, 'text-amber-600 dark:text-amber-400' => $item->stock_qty_milli >= 0])>
                            {{ Quantity::format($item->stock_qty_milli) }} <span class="font-normal text-zinc-400">{{ $item->unit->code }}</span>
                        </p>
                        @can('stock.receive')
                            <x-button :href="route('stock.in.create', $item)" variant="secondary">{{ __('Stock in') }}</x-button>
                        @endcan
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
    <div class="mt-4">{{ $items->links() }}</div>
@endsection
