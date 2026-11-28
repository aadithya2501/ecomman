<div class="flex items-center justify-between">
    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $card['label'] }}</p>
    <span class="grid size-9 place-items-center rounded-xl bg-accent/10 text-accent">
        <x-dynamic-component :component="$card['icon']" class="size-5" />
    </span>
</div>
@if (isset($card['value']))
    <p class="mt-3 text-3xl font-semibold tabular-nums tracking-tight">{{ $card['value'] }}</p>
    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ trans_choice('item needs restocking|items need restocking', $card['value']) }}</p>
@else
    <p class="mt-4 text-sm text-zinc-400 dark:text-zinc-500">{{ __('Available after setup') }}</p>
@endif
