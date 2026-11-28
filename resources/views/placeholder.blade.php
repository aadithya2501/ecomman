@extends('layouts.app')

@section('title', __($title))

@section('content')
    <div class="grid place-items-center rounded-2xl bg-white px-6 py-20 text-center shadow-sm ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10">
        <span class="grid size-12 place-items-center rounded-2xl bg-accent/10 text-accent">
            <x-heroicon-o-wrench-screwdriver class="size-6" />
        </span>
        <h2 class="mt-4 text-lg font-semibold">{{ __($title) }}</h2>
        <p class="mt-1 max-w-sm text-sm text-zinc-500 dark:text-zinc-400">{{ __('This section is on its way.') }}</p>
    </div>
@endsection
