@extends(\App\Support\Ui\Layout::forRequest())

@section('title', __('Stock in'))

@section('content')
    <div class="mx-auto max-w-xl">
        @include('stock._header', ['title' => __('Stock in')])
        <x-card class="mt-6 p-6 [#app-modal_&]:mt-0 [#app-modal_&]:p-0 [#app-modal_&]:shadow-none [#app-modal_&]:ring-0">
            <form method="POST" action="{{ route('stock.in.store', $item) }}" class="space-y-5">
                @csrf @businessField
                @include('stock._quantity')
                @if ($item->track_serials)
                    @include('stock._serial-inputs')
                @endif
                <x-form.input name="note" :label="__('Note (optional)')" :placeholder="__('e.g. Delivery from supplier')" maxlength="255" />
                <div class="flex justify-end gap-3">
                    <x-button :href="route('items.show', $item)" variant="secondary" data-modal-close>{{ __('Cancel') }}</x-button>
                    <x-button>{{ __('Add to stock') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
