@extends('layouts.app')

@section('title', __('Add item'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <a href="{{ route('items.index') }}" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white"><x-heroicon-m-arrow-left class="size-4" />{{ __('Items') }}</a>
        <h2 class="mt-3 text-xl font-semibold tracking-tight">{{ __('Add item') }}</h2>
        <form method="POST" action="{{ route('items.store') }}" class="mt-6">
            @csrf
            @businessField
            @include('catalogue.items._form', ['openingStockField' => view('catalogue.items._opening-stock')])
            <div class="mt-6 flex justify-end gap-3">
                <x-button :href="route('items.index')" variant="secondary">{{ __('Cancel') }}</x-button>
                <x-button>{{ __('Save item') }}</x-button>
            </div>
        </form>
    </div>
@endsection
