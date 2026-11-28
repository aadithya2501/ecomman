@extends('layouts.app')

@section('title', __('Units'))

@section('content')
    <div class="mx-auto max-w-3xl">
        @if (Route::has('items.index'))
            <a href="{{ route('items.index') }}" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white"><x-heroicon-m-arrow-left class="size-4" />{{ __('Items') }}</a>
        @endif
        <h2 class="mt-3 text-xl font-semibold tracking-tight">{{ __('Units') }}</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('How you count and sell items. Turn on decimals for units like metres or kilograms.') }}</p>

        <x-card class="mt-6 p-5">
            <form method="POST" action="{{ route('units.store') }}" class="grid gap-4 sm:grid-cols-[1fr_8rem_auto_auto] sm:items-end">
                @csrf @businessField
                <x-form.input name="name" :label="__('Name')" :placeholder="__('e.g. Roll')" required />
                <x-form.input name="code" :label="__('Short code')" placeholder="roll" required maxlength="12" data-rule-unitcode="true" />
                <label class="flex items-center gap-2 pb-2.5 text-sm"><input type="checkbox" name="allows_decimal" value="1" class="size-4 rounded border-zinc-300 text-accent accent-accent">{{ __('Decimals') }}</label>
                <x-button>{{ __('Add unit') }}</x-button>
            </form>
        </x-card>

        <x-card class="mt-4 divide-y divide-zinc-100 dark:divide-white/5">
            @forelse ($units as $unit)
                <form method="POST" action="{{ route('units.update', $unit) }}" class="grid items-center gap-3 px-5 py-3 sm:grid-cols-[1fr_8rem_auto_auto]">
                    @csrf @method('PUT') @businessField
                    <div data-field>
                        <input name="name" value="{{ $unit->name }}" id="unit-{{ $unit->id }}-name" required maxlength="40" aria-label="{{ __('Name') }}" class="w-full rounded-xl border-0 bg-transparent px-3 py-2 text-sm ring-1 ring-zinc-200 focus:ring-2 focus:ring-accent dark:ring-white/10">
                    </div>
                    <div data-field>
                        <input name="code" value="{{ $unit->code }}" id="unit-{{ $unit->id }}-code" required maxlength="12" data-rule-unitcode="true" aria-label="{{ __('Short code') }}" class="w-full rounded-xl border-0 bg-transparent px-3 py-2 font-mono text-sm ring-1 ring-zinc-200 focus:ring-2 focus:ring-accent dark:ring-white/10">
                    </div>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="allows_decimal" value="1" @checked($unit->allows_decimal) class="size-4 rounded border-zinc-300 text-accent accent-accent">{{ __('Decimals') }}</label>
                    <div class="flex gap-2">
                        <x-button variant="secondary">{{ __('Save') }}</x-button>
                        <button type="submit" form="delete-unit-{{ $unit->id }}" class="rounded-xl px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">{{ __('Delete') }}</button>
                    </div>
                </form>
                <form id="delete-unit-{{ $unit->id }}" method="POST" action="{{ route('units.destroy', $unit) }}" data-confirm="{{ __('Delete this? You can restore it later.') }}" hidden>@csrf @method('DELETE') @businessField</form>
            @empty
                <p class="px-5 py-10 text-center text-sm text-zinc-500">{{ __('No units yet.') }}</p>
            @endforelse
        </x-card>

        @if ($deleted->isNotEmpty())
            <h3 class="mt-8 text-sm font-semibold text-zinc-500">{{ __('Deleted') }}</h3>
            <x-card class="mt-2 divide-y divide-zinc-100 dark:divide-white/5">
                @foreach ($deleted as $gone)
                    <div class="flex items-center justify-between px-5 py-3 text-sm">
                        <span class="text-zinc-500">{{ $gone->name }}@isset($gone->code) <span class="font-mono">({{ $gone->code }})</span>@endisset</span>
                        <form method="POST" action="{{ route('units.restore', $gone) }}">@csrf @businessField
                            <button class="rounded-lg px-2.5 py-1 font-medium text-accent hover:bg-accent/10">{{ __('Restore') }}</button>
                        </form>
                    </div>
                @endforeach
            </x-card>
        @endif
    </div>
@endsection
