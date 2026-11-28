@php use App\Support\Quantity; @endphp
<x-card class="mt-6 overflow-hidden">
    <div class="border-b border-zinc-100 px-5 py-4 dark:border-white/5"><h3 class="text-sm font-semibold">{{ __('Stock history') }}</h3></div>
    @if ($movements->isEmpty())
        <p class="px-5 py-10 text-center text-sm text-zinc-500">{{ __('No stock changes yet.') }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                    <tr><th class="px-5 py-2.5">{{ __('When') }}</th><th class="px-5 py-2.5">{{ __('Change') }}</th><th class="px-5 py-2.5 text-right">{{ __('Quantity') }}</th><th class="px-5 py-2.5 text-right">{{ __('Balance') }}</th><th class="hidden px-5 py-2.5 md:table-cell">{{ __('By') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-white/5">
                    @foreach ($movements as $m)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 text-zinc-500">{{ $m->created_at?->format('j M Y, g:i a') }}</td>
                            <td class="px-5 py-3">
                                <span class="font-medium">{{ $m->type->label() }}</span>
                                @if ($m->reason) <span class="text-zinc-500">· {{ $m->reason->label() }}</span>@endif
                                @if ($m->note)<p class="text-xs text-zinc-500">{{ $m->note }}</p>@endif
                            </td>
                            <td @class(['whitespace-nowrap px-5 py-3 text-right tabular-nums', 'text-emerald-600 dark:text-emerald-400' => $m->quantity_milli > 0, 'text-red-600 dark:text-red-400' => $m->quantity_milli < 0])>
                                {{ $m->quantity_milli > 0 ? '+' : '' }}{{ Quantity::format($m->quantity_milli) }} {{ $item->unit->code }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums">{{ Quantity::format($m->balance_after_milli) }}</td>
                            <td class="hidden px-5 py-3 text-zinc-500 md:table-cell">{{ $m->user?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3">{{ $movements->links() }}</div>
    @endif
</x-card>
