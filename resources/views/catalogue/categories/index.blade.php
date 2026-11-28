@extends('layouts.app')

@section('title', __('Categories'))

@section('content')
    <div class="mx-auto max-w-3xl">
        @if (Route::has('items.index'))
            <a href="{{ route('items.index') }}" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white"><x-heroicon-m-arrow-left class="size-4" />{{ __('Items') }}</a>
        @endif
        <h2 class="mt-3 text-xl font-semibold tracking-tight">{{ __('Categories') }}</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Group items to find them faster.') }}</p>

        <x-card class="mt-6 p-5">
            <form method="POST" action="{{ route('categories.store') }}" class="flex flex-col gap-4 sm:flex-row sm:items-end">
                @csrf @businessField
                <div class="flex-1"><x-form.input name="name" :label="__('Name')" :placeholder="__('e.g. Fittings')" required /></div>
                <x-button>{{ __('Add category') }}</x-button>
            </form>
        </x-card>

        <x-card class="mt-4 divide-y divide-zinc-100 dark:divide-white/5">
            @forelse ($categories as $category)
                <form method="POST" action="{{ route('categories.update', $category) }}" class="flex items-center gap-3 px-5 py-3">
                    @csrf @method('PUT') @businessField
                    <div data-field class="min-w-0 flex-1">
                    <input name="name" value="{{ $category->name }}" id="category-{{ $category->id }}-name" required maxlength="80" aria-label="{{ __('Name') }}" class="w-full rounded-xl border-0 bg-transparent px-3 py-2 text-sm ring-1 ring-zinc-200 focus:ring-2 focus:ring-accent dark:ring-white/10">
                    </div>
                    <x-button variant="secondary">{{ __('Save') }}</x-button>
                    <button type="submit" form="delete-category-{{ $category->id }}" class="rounded-xl px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">{{ __('Delete') }}</button>
                </form>
                <form id="delete-category-{{ $category->id }}" method="POST" action="{{ route('categories.destroy', $category) }}" data-confirm="{{ __('Delete this? You can restore it later.') }}" hidden>@csrf @method('DELETE') @businessField</form>
            @empty
                <p class="px-5 py-10 text-center text-sm text-zinc-500">{{ __('No categories yet.') }}</p>
            @endforelse
        </x-card>

        @if ($deleted->isNotEmpty())
            <h3 class="mt-8 text-sm font-semibold text-zinc-500">{{ __('Deleted') }}</h3>
            <x-card class="mt-2 divide-y divide-zinc-100 dark:divide-white/5">
                @foreach ($deleted as $gone)
                    <div class="flex items-center justify-between px-5 py-3 text-sm">
                        <span class="text-zinc-500">{{ $gone->name }}@isset($gone->code) <span class="font-mono">({{ $gone->code }})</span>@endisset</span>
                        <form method="POST" action="{{ route('categories.restore', $gone) }}">@csrf @businessField
                            <button class="rounded-lg px-2.5 py-1 font-medium text-accent hover:bg-accent/10">{{ __('Restore') }}</button>
                        </form>
                    </div>
                @endforeach
            </x-card>
        @endif
    </div>
@endsection
