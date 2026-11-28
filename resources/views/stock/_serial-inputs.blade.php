{{-- Text boxes for new serial numbers, one per unit; JS keeps the count in step with the quantity. --}}
<div data-serial-inputs data-quantity-input="{{ $quantityInput ?? '#quantity' }}" @isset($enabledBy) data-enabled-by="{{ $enabledBy }}" @endisset
     data-old='@json(old('serials', []))' data-placeholder="{{ __('Serial / IMEI') }}" hidden>
    <p class="text-sm font-medium">{{ __('Serial numbers') }}</p>
    <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ __('One for each unit. Scan or type them.') }}</p>
    <div class="mt-2 grid gap-2 sm:grid-cols-2" data-serial-list></div>
</div>
@error('serials')<p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
