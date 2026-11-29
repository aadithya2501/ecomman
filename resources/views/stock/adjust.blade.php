@extends(\App\Support\Ui\Layout::forRequest())

@section('title', __('Adjust stock'))

@section('content')
    <div class="mx-auto max-w-xl">
        @include('stock._header', ['title' => __('Adjust stock')])
        <x-card class="mt-6 p-6 [#app-modal_&]:mt-0 [#app-modal_&]:p-0 [#app-modal_&]:shadow-none [#app-modal_&]:ring-0">
            <form method="POST" action="{{ route('stock.adjust.store', $item) }}" class="space-y-5">
                @csrf @businessField
                <fieldset>
                    <legend class="text-sm font-medium">{{ __('Change') }}</legend>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        @foreach (['remove' => __('Remove from stock'), 'add' => __('Add to stock')] as $value => $label)
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl p-3 text-sm ring-1 ring-zinc-200 has-[:checked]:bg-accent/5 has-[:checked]:ring-2 has-[:checked]:ring-accent dark:ring-white/10">
                                <input type="radio" name="direction" value="{{ $value }}" @checked(old('direction', 'remove') === $value) class="size-4 accent-accent">{{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                @include('stock._quantity')
                @if ($item->track_serials)
                    <div data-adjust-serials="add">@include('stock._serial-inputs')</div>
                    <fieldset data-adjust-serials="remove">
                        <legend class="text-sm font-medium">{{ __('Which serial numbers are leaving stock?') }}</legend>
                        <div class="mt-2 grid max-h-64 gap-1.5 overflow-y-auto sm:grid-cols-2">
                            @forelse ($inStockSerials as $serial)
                                <label class="flex items-center gap-2 rounded-lg px-2 py-1.5 font-mono text-sm ring-1 ring-zinc-200 dark:ring-white/10">
                                    <input type="checkbox" name="serials[]" value="{{ $serial }}" @checked(in_array($serial, old('serials', []), true)) class="size-4 rounded accent-accent">{{ $serial }}
                                </label>
                            @empty
                                <p class="text-sm text-zinc-500">{{ __('No serial numbers in stock.') }}</p>
                            @endforelse
                        </div>
                    </fieldset>
                @endif
                <x-form.select name="reason" :label="__('Reason')" :placeholder="__('Pick a reason')"
                    :options="collect(\App\Enums\AdjustmentReason::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()" required />
                <x-form.input name="note" :label="__('Note (optional)')" maxlength="255" />
                <div class="flex justify-end gap-3">
                    <x-button :href="route('items.show', $item)" variant="secondary" data-modal-close>{{ __('Cancel') }}</x-button>
                    <x-button>{{ __('Save adjustment') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
