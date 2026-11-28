@props(['title', 'subtitle' => null, 'addUrl' => null, 'addLabel' => null, 'addSize' => 'md', 'searchPlaceholder' => __('Search')])
{{-- Page title, search box, filters ($slot) and the Add button above a DataTable. --}}
<div class="mb-4 flex flex-wrap items-center gap-3">
    <div class="mr-auto min-w-0">
        <h2 class="text-xl font-semibold tracking-tight">{{ $title }}</h2>
        @if ($subtitle)<p class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">{{ $subtitle }}</p>@endif
    </div>
    <label class="relative w-full sm:w-64">
        <x-heroicon-m-magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
        <span class="sr-only">{{ __('Search') }}</span>
        <input type="search" data-table-search placeholder="{{ $searchPlaceholder }}"
               class="block w-full rounded-xl border-0 bg-surface py-2 pl-9 pr-10 text-sm shadow-sm ring-1 ring-zinc-200 placeholder:text-zinc-400 focus:ring-2 focus:ring-accent dark:bg-zinc-900 dark:ring-white/10">
        <kbd class="pointer-events-none absolute right-2.5 top-1/2 hidden -translate-y-1/2 rounded border border-zinc-200 px-1.5 text-[10px] text-zinc-400 lg:block dark:border-white/10">/</kbd>
    </label>
    {{ $slot }}
    @if ($addUrl)
        <x-button :href="$addUrl" data-modal data-modal-size="{{ $addSize }}" data-shortcut="new"><x-heroicon-m-plus class="size-4" />{{ $addLabel }}</x-button>
    @endif
</div>
