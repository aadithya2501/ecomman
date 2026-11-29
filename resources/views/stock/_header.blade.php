<a data-page-only href="{{ route('items.show', $item) }}" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white"><x-heroicon-m-arrow-left class="size-4" />{{ $item->name }}</a>
<h2 data-page-only class="mt-3 text-xl font-semibold tracking-tight">{{ $title }}</h2>
<p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('In stock now: :qty', ['qty' => \App\Support\Quantity::format($item->stock_qty_milli).' '.$item->unit->code]) }}</p>
