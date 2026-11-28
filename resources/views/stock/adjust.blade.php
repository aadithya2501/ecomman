@extends('layouts.app')

@section('title', __('Adjust stock'))

@section('content')
    <div class="mx-auto max-w-xl">
        @include('stock._header', ['title' => __('Adjust stock')])
        <x-card class="mt-6 p-6">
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
                @stack('adjust-fields')
                <x-form.select name="reason" :label="__('Reason')" :placeholder="__('Pick a reason')"
                    :options="collect(\App\Enums\AdjustmentReason::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()" />
                <x-form.input name="note" :label="__('Note (optional)')" maxlength="255" />
                <div class="flex justify-end gap-3">
                    <x-button :href="route('items.show', $item)" variant="secondary">{{ __('Cancel') }}</x-button>
                    <x-button>{{ __('Save adjustment') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
