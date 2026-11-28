@extends('layouts.app')

@section('title', $item->name)

@section('content')
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('items.show', $item) }}" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white"><x-heroicon-m-arrow-left class="size-4" />{{ $item->name }}</a>
        <h2 class="mt-3 text-xl font-semibold tracking-tight">{{ __('Edit item') }}</h2>
        <form method="POST" action="{{ route('items.update', $item) }}" class="mt-6">
            @csrf
            @method('PUT')
            @businessField
            @include('catalogue.items._form')
            <div class="mt-6 flex justify-end gap-3">
                <x-button :href="route('items.show', $item)" variant="secondary">{{ __('Cancel') }}</x-button>
                <x-button>{{ __('Save changes') }}</x-button>
            </div>
        </form>
    </div>
@endsection
