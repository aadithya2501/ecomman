@extends('layouts.app')

@section('title', __('Staff'))

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">{{ __('Staff') }}</h2>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('People who can sign in to this shop, and what they can do.') }}</p>
        </div>
        <x-button :href="route('staff.create')"><x-heroicon-m-plus class="size-4" />{{ __('Add staff') }}</x-button>
    </div>

    <x-card class="overflow-hidden">
        <ul role="list" class="divide-y divide-zinc-100 dark:divide-white/5">
            @foreach ($staff as $member)
                @php($role = $roles[$member->id] ?? null)
                <li class="flex items-center gap-4 px-5 py-4">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full bg-zinc-100 text-sm font-semibold text-zinc-600 dark:bg-white/10 dark:text-zinc-300">
                        {{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="flex items-center gap-2 truncate text-sm font-medium">
                            {{ $member->name }}
                            @if ($member->id === auth()->id())
                                <span class="rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-600 dark:bg-white/10 dark:text-zinc-300">{{ __('You') }}</span>
                            @endif
                        </p>
                        <p class="truncate text-sm text-zinc-500 dark:text-zinc-400">{{ $member->email }}</p>
                    </div>
                    <div class="hidden items-center gap-2 sm:flex">
                        @if ($role)
                            <span class="rounded-full bg-accent/10 px-2.5 py-1 text-xs font-medium text-accent">{{ __(config("kada_permissions.labels.{$role}")) }}</span>
                        @endif
                        @if ($member->pivot->is_active)
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">{{ __('Active') }}</span>
                        @else
                            <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-500 dark:bg-white/10 dark:text-zinc-400">{{ __('Off') }}</span>
                        @endif
                    </div>
                    <a href="{{ route('staff.edit', $member->id) }}" class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-accent hover:bg-accent/10">{{ __('Edit') }}</a>
                </li>
            @endforeach
        </ul>
    </x-card>

    @if ($removed->isNotEmpty())
        <h3 class="mt-8 text-sm font-semibold text-zinc-500">{{ __('Removed') }}</h3>
        <x-card class="mt-2 divide-y divide-zinc-100 dark:divide-white/5">
            @foreach ($removed as $gone)
                <div class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                    <span class="min-w-0 truncate text-zinc-500">{{ $gone->name }} · {{ $gone->email }}</span>
                    <form method="POST" action="{{ route('staff.restore', $gone->id) }}">@csrf @businessField
                        <button class="rounded-lg px-2.5 py-1 font-medium text-accent hover:bg-accent/10">{{ __('Restore') }}</button>
                    </form>
                </div>
            @endforeach
        </x-card>
    @endif
@endsection
