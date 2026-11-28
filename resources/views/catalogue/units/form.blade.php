@extends(\App\Support\Ui\Layout::forRequest())

@section('title', $unit->exists ? __('Edit unit') : __('Add unit'))

@section('content')
    <div class="mx-auto max-w-lg">
        <h2 class="mb-4 text-xl font-semibold tracking-tight" data-page-only>{{ $unit->exists ? __('Edit unit') : __('Add unit') }}</h2>
        <form method="POST" action="{{ $unit->exists ? route('units.update', $unit) : route('units.store') }}" class="space-y-5">
            @csrf @businessField
            @if ($unit->exists) @method('PUT') @endif
            <x-form.input name="name" :label="__('Name')" :value="$unit->name" :placeholder="__('e.g. Roll')" required maxlength="40" />
            <x-form.input name="code" :label="__('Short code')" :value="$unit->code" placeholder="roll" required maxlength="12" data-rule-unitcode="true" :hint="__('Shown next to quantities, like 12 pcs or 2.5 m.')" />
            <div data-field>
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="allows_decimal" value="0">
                    <input type="checkbox" name="allows_decimal" value="1" @checked(old('allows_decimal', $unit->allows_decimal)) class="size-4 rounded accent-accent">
                    {{ __('Allow decimals (for metres, kilograms…)') }}
                </label>
                @error('allows_decimal')<p data-server-error class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div class="flex justify-end gap-3">
                <x-button :href="route('units.index')" variant="secondary" data-modal-close>{{ __('Cancel') }}</x-button>
                <x-button>{{ $unit->exists ? __('Save') : __('Add unit') }}</x-button>
            </div>
        </form>
    </div>
@endsection
