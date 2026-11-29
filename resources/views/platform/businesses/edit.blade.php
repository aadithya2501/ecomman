@extends(\App\Support\Ui\Layout::forRequest())

@section('modal-size', 'drawer')

@section('title', $business->name)

@section('content')
    <div class="mx-auto max-w-3xl">
        <a data-page-only href="{{ route('platform.businesses.index') }}" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white"><x-heroicon-m-arrow-left class="size-4" />{{ __('Shops') }}</a>
        <h2 data-page-only class="mt-3 text-xl font-semibold tracking-tight">{{ __('Edit :name', ['name' => $business->name]) }}</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __($business->type()->label) }} · {{ $business->slug }}</p>

        <form method="POST" action="{{ route('platform.businesses.update', $business) }}" class="mt-6 space-y-6 [#app-modal_&]:mt-0">
            @csrf @method('PUT')
            @include('settings._fields')
            <div class="flex justify-end gap-3">
                <x-button :href="route('platform.businesses.index')" variant="secondary" data-modal-close>{{ __('Cancel') }}</x-button>
                <x-button>{{ __('Save shop') }}</x-button>
            </div>
        </form>

        <x-card data-page-only class="mt-8 flex flex-wrap items-center justify-between gap-4 p-6 ring-red-600/20 dark:ring-red-500/20">
            <div>
                <h3 class="text-sm font-semibold text-red-700 dark:text-red-400">{{ __('Delete this shop') }}</h3>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Its staff can no longer sign in to it. Nothing is erased; you can restore it from the shop list.') }}</p>
            </div>
            <form method="POST" action="{{ route('platform.businesses.destroy', $business) }}" data-confirm="{{ __('Delete :name? Its staff will be signed out of it.', ['name' => $business->name]) }}">
                @csrf @method('DELETE')
                <x-button variant="secondary" class="text-red-600 dark:text-red-400"><x-heroicon-m-trash class="size-4" />{{ __('Delete shop') }}</x-button>
            </form>
        </x-card>
    </div>
@endsection
