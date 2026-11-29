<x-card class="mt-6 overflow-hidden">
    <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4 dark:border-white/5">
        <h3 class="text-sm font-semibold">{{ __('Serial numbers') }}</h3>
        <span class="text-xs text-zinc-500">{{ trans_choice(':count in stock|:count in stock', $serials->where('status', 'in_stock')->count(), ['count' => $serials->where('status', 'in_stock')->count()]) }}</span>
    </div>
    @if ($serials->isEmpty())
        <p class="px-5 py-8 text-center text-sm text-zinc-500">{{ __('No serial numbers recorded yet.') }}</p>
    @else
        <ul class="grid max-h-64 gap-px overflow-y-auto bg-zinc-100 sm:grid-cols-2 lg:grid-cols-3 dark:bg-white/5">
            @foreach ($serials as $serial)
                <li class="flex items-center justify-between bg-surface px-5 py-2.5 dark:bg-zinc-900">
                    <span class="font-mono text-sm">{{ $serial->serial }}</span>
                    <span @class(['rounded-full px-2 py-0.5 text-xs font-medium',
                        'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' => $serial->status === 'in_stock',
                        'bg-zinc-100 text-zinc-600 dark:bg-white/10 dark:text-zinc-300' => $serial->status !== 'in_stock'])>{{ $serial->statusLabel() }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</x-card>
