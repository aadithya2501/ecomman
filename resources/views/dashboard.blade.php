@extends('layouts.app')

@section('title', __('Dashboard'))

@section('content')
    @php($hour = (int) now()->format('G'))
    <div class="mb-8">
        <h2 class="text-2xl font-semibold tracking-tight">
            {{ $hour < 12 ? __('Good morning') : ($hour < 17 ? __('Good afternoon') : __('Good evening')) }}, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}
        </h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __("Here's how :shop is doing today.", ['shop' => $business->name]) }}</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => __("Today's sales"), 'icon' => 'heroicon-o-banknotes'],
            ['label' => __('Bills today'), 'icon' => 'heroicon-o-receipt-percent'],
            ['label' => __('Low stock'), 'icon' => 'heroicon-o-archive-box-arrow-down'],
            ['label' => __('Credit due'), 'icon' => 'heroicon-o-clock'],
        ] as $card)
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $card['label'] }}</p>
                    <span class="grid size-9 place-items-center rounded-xl bg-accent/10 text-accent">
                        <x-dynamic-component :component="$card['icon']" class="size-5" />
                    </span>
                </div>
                <p class="mt-4 text-sm text-zinc-400 dark:text-zinc-500">{{ __('Available after setup') }}</p>
            </div>
        @endforeach
    </div>
@endsection
