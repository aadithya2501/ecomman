@extends(\App\Support\Ui\Layout::forRequest())

@section('modal-size', 'drawer')

@section('title', __('Add item'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <a data-page-only href="{{ route('items.index') }}" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white"><x-heroicon-m-arrow-left class="size-4" />{{ __('Items') }}</a>
        <h2 data-page-only class="mt-3 text-xl font-semibold tracking-tight">{{ __('Add item') }}</h2>
        <form method="POST" action="{{ route('items.store') }}" class="mt-6 [#app-modal_&]:mt-0">
            @csrf
            @businessField
            @include('catalogue.items._form')
            <div class="mt-6 flex justify-end gap-3 [#app-modal_&]:sticky [#app-modal_&]:-bottom-5 [#app-modal_&]:-mx-5 [#app-modal_&]:border-t [#app-modal_&]:border-zinc-100 [#app-modal_&]:bg-surface [#app-modal_&]:px-5 [#app-modal_&]:py-3 dark:[#app-modal_&]:border-white/5 dark:[#app-modal_&]:bg-zinc-900">
                <x-button :href="route('items.index')" variant="secondary" data-modal-close>{{ __('Cancel') }}</x-button>
                <x-button>{{ __('Save item') }}</x-button>
            </div>
        </form>
    </div>
@endsection
