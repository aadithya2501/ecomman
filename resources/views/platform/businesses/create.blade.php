@extends(\App\Support\Ui\Layout::forRequest())

@section('modal-size', 'drawer')

@section('title', __('Add a shop'))

@section('content')
    <div class="mx-auto max-w-2xl">
        <a data-page-only href="{{ route('platform.businesses.index') }}" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white"><x-heroicon-m-arrow-left class="size-4" />{{ __('Shops') }}</a>
        <h2 data-page-only class="mt-3 text-xl font-semibold tracking-tight">{{ __('Add a shop') }}</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('The shop type sets up sensible defaults. The owner can change them later.') }}</p>

        <form method="POST" action="{{ route('platform.businesses.store') }}" class="mt-6 space-y-6 [#app-modal_&]:mt-0">
            @csrf
            <x-card class="p-6">
                <h3 class="text-sm font-semibold">{{ __('Shop') }}</h3>
                <div class="mt-4 space-y-5">
                    <x-form.input name="shop[name]" :label="__('Shop name')" required maxlength="255" />

                    <fieldset>
                        <legend class="text-sm font-medium">{{ __('Type of shop') }}</legend>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @foreach ($types as $type)
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl p-3.5 ring-1 ring-zinc-200 transition hover:bg-zinc-50 has-[:checked]:bg-accent/5 has-[:checked]:ring-2 has-[:checked]:ring-accent dark:ring-white/10 dark:hover:bg-white/5">
                                    <input type="radio" name="shop[business_type]" value="{{ $type->key }}" @checked(old('shop.business_type', 'general') === $type->key) class="size-4 border-zinc-300 text-accent accent-accent focus:ring-accent">
                                    <span class="text-sm font-medium">{{ __($type->label) }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('shop.business_type')<p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                    </fieldset>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-form.input name="shop[gstin]" :label="__('GSTIN (optional)')" data-rule-gstin="true" maxlength="15" class="uppercase" />
                        <x-form.input name="shop[phone]" type="tel" :label="__('Phone (optional)')" />
                    </div>

                    <div>
                        <label for="accent" class="block text-sm font-medium">{{ __('Brand colour') }}</label>
                        <div class="mt-1.5 flex items-center gap-3">
                            <input id="accent" name="shop[accent_color]" type="color" value="{{ old('shop.accent_color', '#4f46e5') }}"
                                   class="h-10 w-14 cursor-pointer rounded-lg border-0 bg-transparent p-0">
                            <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Used for buttons and highlights in this shop.') }}</span>
                        </div>
                        @error('shop.accent_color')<p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                    </div>
                </div>
            </x-card>

            <x-card class="p-6">
                <h3 class="text-sm font-semibold">{{ __('Owner') }}</h3>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ __('If the owner already has an account, use the same email. Their password stays the same.') }}</p>
                <div class="mt-4 space-y-5">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-form.input name="owner[name]" :label="__('Name')" required />
                        <x-form.input name="owner[email]" type="email" :label="__('Email')" required maxlength="255" />
                    </div>
                    <x-form.input name="owner[password]" type="password" minlength="8" :label="__('Password')" :hint="__('At least 8 characters.')" autocomplete="new-password" />
                </div>
            </x-card>

            <div class="flex justify-end gap-3">
                <x-button :href="route('platform.businesses.index')" variant="secondary" data-modal-close>{{ __('Cancel') }}</x-button>
                <x-button>{{ __('Create shop') }}</x-button>
            </div>
        </form>
    </div>
@endsection
