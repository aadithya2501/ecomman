@php
    use App\Support\GstRate;
    use App\Support\Money;
    use App\Support\Quantity;
    $unitOptions = $units->mapWithKeys(fn ($u) => [$u->id => "{$u->name} ({$u->code})"])->all();
    $unitDecimals = $units->mapWithKeys(fn ($u) => [$u->id => ['decimals' => $u->allows_decimal ? '1' : '0']])->all();
@endphp
<div class="space-y-6">
    <x-card class="p-6">
        <h3 class="text-sm font-semibold">{{ __('Basics') }}</h3>
        <div class="mt-4 grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2"><x-form.input name="name" :label="__('Item name')" :value="$item->name" required maxlength="160" /></div>
            <x-form.select name="category_id" :label="__('Category')" :options="$categories->pluck('name', 'id')->all()" :selected="$item->category_id" :placeholder="__('No category')" />
            <x-form.input name="sku" :label="__('SKU')" :value="$item->sku" data-rule-sku="true" maxlength="40" :hint="__('Leave blank to number it automatically.')" />
            <x-form.input name="barcode" :label="__('Barcode (optional)')" :value="$item->barcode" maxlength="64" />
            @if ($item->exists)
                <label class="flex items-center gap-2 self-end pb-2.5 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active)) class="size-4 rounded border-zinc-300 text-accent accent-accent">
                    {{ __('Active (shown for billing)') }}
                </label>
            @endif
        </div>
    </x-card>

    <x-card class="p-6">
        <h3 class="text-sm font-semibold">{{ __('Tax') }}</h3>
        <div class="mt-4 grid gap-5 sm:grid-cols-2">
            <x-form.select name="gst_rate_bp" :label="__('GST rate')" :options="GstRate::options()" :selected="$item->gst_rate_bp" required />
            <x-form.input name="hsn_code" :label="__('HSN code (optional)')" :value="$item->hsn_code" data-rule-hsn="true" inputmode="numeric" maxlength="8" />
        </div>
    </x-card>

    <x-card class="p-6">
        <h3 class="text-sm font-semibold">{{ __('Units') }}</h3>
        <div class="mt-4 grid gap-5 sm:grid-cols-3">
            <x-form.select name="unit_id" :label="__('Sold in')" :options="$unitOptions" :option-data="$unitDecimals" :selected="$item->unit_id" required />
            <x-form.select name="alt_unit_id" :label="__('Also bought or sold in')" :options="$unitOptions" :selected="$item->alt_unit_id" :placeholder="__('Nothing else')" />
            <x-form.input name="alt_unit_factor" :label="__('How many in one of those?')" :value="Quantity::toInput($item->alt_unit_factor_milli)" data-rule-quantity="true" data-rule-positive="true" data-decimals-from="#unit_id" :hint="__('e.g. 1 box = 10 pieces → 10')" inputmode="decimal" />
        </div>
    </x-card>

    @can('prices.edit')
        <x-card class="p-6">
            <h3 class="text-sm font-semibold">{{ __('Prices') }}</h3>
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <x-form.input name="sale_price" data-rule-money="true" :label="__('Sale price (₹)')" :value="Money::toInput($item->sale_price_paise)" inputmode="decimal" />
                <x-form.input name="mrp" data-rule-money="true" :label="__('MRP (₹)')" :value="Money::toInput($item->mrp_paise)" inputmode="decimal" />
                @if ($business->hasFeature('trade_price'))
                    <x-form.input name="trade_price" data-rule-money="true" :label="__('Trade price for plumbers, electricians and contractors (₹)')" :value="Money::toInput($item->trade_price_paise)" inputmode="decimal" />
                @endif
                @can('view-cost')
                    <x-form.input name="cost_price" data-rule-money="true" :label="__('Cost price (₹)')" :value="Money::toInput($item->cost_price_paise)" inputmode="decimal" :hint="__('Only owners and managers see this.')" />
                @endcan
            </div>
        </x-card>
    @else
        <x-card class="p-6">
            <h3 class="text-sm font-semibold">{{ __('Prices') }}</h3>
            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">{{ __('The owner sets prices. New items show "Price needed" until then.') }}</p>
            @can('view-cost')
                <div class="mt-4 max-w-xs"><x-form.input name="cost_price" data-rule-money="true" :label="__('Cost price (₹)')" :value="Money::toInput($item->cost_price_paise)" inputmode="decimal" /></div>
            @endcan
        </x-card>
    @endcan

    <x-card class="p-6">
        <h3 class="text-sm font-semibold">{{ __('Stock') }}</h3>
        <div class="mt-4 grid gap-5 sm:grid-cols-2">
            @if (! $item->exists)
                @include('catalogue.items._opening-stock')
            @endif
            <x-form.input name="reorder_level" :label="__('Reorder level')" :value="Quantity::toInput($item->reorder_level_milli)" data-rule-quantity="true" data-decimals-from="#unit_id" min="0" inputmode="decimal" :hint="__('Shows in Low stock when stock falls to this.')" />
            @if ($business->hasFeature('warranty'))
                <x-form.input name="warranty_months" type="number" min="0" max="120" :label="__('Warranty (months)')" :value="$item->warranty_months" />
            @endif
            @if (! $item->exists && $business->hasFeature('serial_numbers'))
                <label class="flex items-start gap-3 rounded-xl p-3.5 ring-1 ring-zinc-200 sm:col-span-2 dark:ring-white/10">
                    <input type="checkbox" id="track_serials" name="track_serials" value="1" @checked(old('track_serials')) class="mt-0.5 size-4 rounded border-zinc-300 text-accent accent-accent">
                    <span><span class="block text-sm font-medium">{{ __('Track serial numbers') }}</span>
                        <span class="block text-xs text-zinc-500 dark:text-zinc-400">{{ __('Each unit gets its own serial or IMEI number. This cannot be changed later.') }}</span></span>
                </label>
                <div class="sm:col-span-2">@include('stock._serial-inputs', ['quantityInput' => '#opening_stock', 'enabledBy' => '#track_serials'])</div>
            @endif
        </div>
    </x-card>
</div>
