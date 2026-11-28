@php($hasAlt = $item->altUnit && $item->alt_unit_factor_milli && ! $item->track_serials)
<div>
    <label for="quantity" class="block text-sm font-medium">{{ __('Quantity') }}</label>
    <div class="mt-1.5 flex gap-2">
        <input id="quantity" name="quantity" value="{{ old('quantity') }}" inputmode="decimal" required autofocus
               data-rule-quantity="true" data-rule-positive="true" @if ($hasAlt) data-decimals-from="#stock-unit" @else data-decimals="{{ $item->unit->allows_decimal ? '1' : '0' }}" @endif
               class="block w-full rounded-xl border-0 bg-surface px-3.5 py-2.5 text-sm shadow-sm ring-1 ring-zinc-300 focus:ring-2 focus:ring-accent dark:bg-zinc-900 dark:ring-zinc-700">
        @if ($hasAlt)
            <select id="stock-unit" name="unit" aria-label="{{ __('Unit') }}" class="rounded-xl border-0 bg-surface py-2.5 pl-3 pr-8 text-sm shadow-sm ring-1 ring-zinc-300 focus:ring-2 focus:ring-accent dark:bg-zinc-900 dark:ring-zinc-700">
                <option value="base" data-decimals="{{ $item->unit->allows_decimal ? '1' : '0' }}" @selected(old('unit') !== 'alt')>{{ $item->unit->code }}</option>
                <option value="alt" data-decimals="{{ $item->altUnit->allows_decimal ? '1' : '0' }}" @selected(old('unit') === 'alt')>{{ $item->altUnit->code }}</option>
            </select>
        @else
            <input type="hidden" name="unit" value="base">
            <span class="grid place-items-center rounded-xl bg-zinc-100 px-3 text-sm text-zinc-600 dark:bg-white/5 dark:text-zinc-300">{{ $item->unit->code }}</span>
        @endif
    </div>
    @if ($hasAlt)
        <p class="mt-1.5 text-xs text-zinc-500">{{ __('1 :alt = :n :base', ['alt' => $item->altUnit->code, 'n' => \App\Support\Quantity::format($item->alt_unit_factor_milli), 'base' => $item->unit->code]) }}</p>
    @endif
    @error('quantity')<p data-server-error class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
</div>
