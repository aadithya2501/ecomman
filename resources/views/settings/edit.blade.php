@extends('layouts.app')

@section('title', __('Settings'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <h2 class="text-xl font-semibold tracking-tight">{{ __('Settings') }}</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Your shop\'s details, as they will appear on bills.') }}</p>

        <form method="POST" action="{{ route('settings.update') }}" class="mt-6 space-y-6">
            @csrf @method('PUT') @businessField

            <x-card class="p-6">
                <h3 class="text-sm font-semibold">{{ __('Shop details') }}</h3>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2"><x-form.input name="name" :label="__('Shop name')" :value="$business->name" required /></div>
                    <x-form.input name="gstin" :label="__('GSTIN (optional)')" :value="$business->gstin" maxlength="15" class="uppercase" />
                    <x-form.select name="state_code" :label="__('State')" :options="collect(config('states'))->map(fn ($name, $code) => $code.' · '.$name)->all()" :selected="$business->state_code" />
                    <x-form.input name="phone" type="tel" :label="__('Phone')" :value="$business->phone" />
                    <div class="sm:col-span-2">
                        <label for="address" class="block text-sm font-medium">{{ __('Address') }}</label>
                        <textarea id="address" name="address" rows="3" maxlength="500" class="mt-1.5 block w-full rounded-xl border-0 bg-surface px-3.5 py-2.5 text-sm shadow-sm ring-1 ring-zinc-300 focus:ring-2 focus:ring-accent dark:bg-zinc-900 dark:ring-zinc-700">{{ old('address', $business->address) }}</textarea>
                        @error('address')<p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                    </div>
                </div>
            </x-card>

            <x-card class="p-6">
                <h3 class="text-sm font-semibold">{{ __('Look') }}</h3>
                <div class="mt-4 flex flex-wrap items-center gap-4">
                    <input id="accent_color" name="accent_color" type="color" value="{{ old('accent_color', $business->accent_color) }}" data-accent-picker
                           class="h-11 w-16 cursor-pointer rounded-lg border-0 bg-transparent p-0" aria-label="{{ __('Brand colour') }}">
                    <div class="flex items-center gap-3 rounded-xl px-4 py-2.5 ring-1 ring-zinc-200 dark:ring-white/10" data-accent-preview style="--accent: {{ $business->accent_color }}">
                        <span class="rounded-lg bg-accent px-3 py-1.5 text-sm font-semibold text-white">{{ __('Button') }}</span>
                        <span class="rounded-full bg-accent/10 px-2.5 py-1 text-xs font-medium text-accent">{{ __('Highlight') }}</span>
                    </div>
                </div>
                @error('accent_color')<p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </x-card>

            <x-card class="p-6">
                <h3 class="text-sm font-semibold">{{ __('Features') }}</h3>
                <div class="mt-4 space-y-3">
                    @foreach ([
                        'trade_price' => [__('Trade prices'), __('A second, lower price for plumbers, electricians and contractors.')],
                        'serial_numbers' => [__('Serial numbers'), __('Record a serial or IMEI number for each unit of chosen items.')],
                        'warranty' => [__('Warranty'), __('Set a warranty period on items.')],
                    ] as $key => [$label, $help])
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl p-3.5 ring-1 ring-zinc-200 has-[:checked]:bg-accent/5 has-[:checked]:ring-accent dark:ring-white/10">
                            <input type="checkbox" name="features[]" value="{{ $key }}" @checked(in_array($key, old('features', $business->settings['features'] ?? []), true)) class="mt-0.5 size-4 rounded accent-accent">
                            <span><span class="block text-sm font-medium">{{ $label }}</span><span class="mt-0.5 block text-xs text-zinc-500 dark:text-zinc-400">{{ $help }}</span></span>
                        </label>
                    @endforeach
                </div>
            </x-card>

            <div class="flex justify-end"><x-button>{{ __('Save settings') }}</x-button></div>
        </form>
    </div>
@endsection
