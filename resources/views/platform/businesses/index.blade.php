@extends('layouts.app')

@section('title', __('Shops'))

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">{{ __('Shops') }}</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ trans_choice(':count shop on the platform|:count shops on the platform', $businesses->count(), ['count' => $businesses->count()]) }}</p>
        </div>
        <x-button :href="route('platform.businesses.create')"><x-heroicon-m-plus class="size-4" />{{ __('Add a shop') }}</x-button>
    </div>

    <x-card class="overflow-hidden">
        <div class="border-b border-zinc-100 p-3 dark:border-white/5">
            <label class="relative block">
                <x-heroicon-m-magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
                <span class="sr-only">{{ __('Search shops') }}</span>
                <input type="search" data-table-search="#shop-list" placeholder="{{ __('Search by shop, type or owner') }}"
                       class="block w-full rounded-xl border-0 bg-zinc-50 py-2 pl-9 pr-3 text-sm ring-1 ring-transparent placeholder:text-zinc-400 focus:bg-white focus:ring-2 focus:ring-accent dark:bg-white/5 dark:focus:bg-zinc-900">
            </label>
        </div>

        @if ($businesses->isEmpty())
            <p class="px-5 py-16 text-center text-sm text-zinc-500 dark:text-zinc-400">{{ __('No shops yet. Add the first one.') }}</p>
        @else
            <ul role="list" id="shop-list" class="divide-y divide-zinc-100 dark:divide-white/5">
                @foreach ($businesses as $shop)
                    <li class="flex items-center gap-4 px-5 py-4" data-search="{{ $shop->name }} {{ __($shop->type()->label) }} {{ $ownerEmails[$shop->id] }}">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl text-sm font-semibold text-white" style="background: {{ $shop->accent_color }}">
                            {{ mb_strtoupper(mb_substr($shop->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $shop->name }}</p>
                            <p class="truncate text-sm text-zinc-500 dark:text-zinc-400">
                                {{ __($shop->type()->label) }}
                                <span class="hidden sm:inline">· {{ $ownerEmails[$shop->id] ?? __('No owner') }}</span>
                            </p>
                        </div>
                        <div class="hidden text-right text-xs text-zinc-500 md:block dark:text-zinc-400">
                            <p>{{ trans_choice(':count person|:count people', $shop->users_count, ['count' => $shop->users_count]) }}</p>
                            <p>{{ __('Added :date', ['date' => $shop->created_at->format('j M Y')]) }}</p>
                        </div>
                        <x-button :href="route('platform.businesses.edit', $shop)" variant="secondary"><x-heroicon-m-pencil-square class="size-4" /><span class="sr-only sm:not-sr-only">{{ __('Edit') }}</span></x-button>
                        <form method="POST" action="{{ route('platform.businesses.enter', $shop) }}">
                            @csrf
                            <x-button variant="secondary">{{ __('Enter') }}<x-heroicon-m-arrow-right class="size-4" /></x-button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    @if ($deleted->isNotEmpty())
        <h3 class="mt-8 text-sm font-semibold text-zinc-500">{{ __('Deleted shops') }}</h3>
        <x-card class="mt-2 divide-y divide-zinc-100 dark:divide-white/5">
            @foreach ($deleted as $gone)
                <div class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                    <span class="text-zinc-500">{{ $gone->name }} · {{ __('deleted :date', ['date' => $gone->deleted_at->format('j M Y')]) }}</span>
                    <form method="POST" action="{{ route('platform.businesses.restore', $gone->id) }}">@csrf
                        <button class="rounded-lg px-2.5 py-1 font-medium text-accent hover:bg-accent/10">{{ __('Restore') }}</button>
                    </form>
                </div>
            @endforeach
        </x-card>
    @endif
@endsection
