<div class="flex h-16 shrink-0 items-center gap-3 pl-5 pr-12 lg:pr-5">
    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-accent text-sm font-semibold text-white shadow-sm shadow-accent/30">
        {{ mb_strtoupper(mb_substr($currentBusiness?->name ?? config('app.name'), 0, 1)) }}
    </span>
    <div class="min-w-0">
        <p class="truncate text-sm font-semibold">{{ $currentBusiness?->name ?? config('app.name') }}</p>
        @if ($currentBusiness)
            <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ __($currentBusiness->type()->label) }}</p>
        @endif
    </div>
</div>

<nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="{{ __('Main') }}">
    @foreach ($navItems as $item)
        {{-- An ".index" entry stays active on its sub-pages (create, edit); other entries match exactly. --}}
        @php($active = request()->routeIs($item['route'])
            || (str_ends_with($item['route'], '.index') && request()->routeIs(\Illuminate\Support\Str::beforeLast($item['route'], '.').'.*')
                && ! collect($navItems)->contains(fn ($other) => $other['route'] !== $item['route'] && request()->routeIs($other['route']))))
        <a href="{{ route($item['route']) }}"
           @class([
               'group flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
               'bg-accent/10 text-accent' => $active,
               'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white' => ! $active,
           ])
           @if ($active) aria-current="page" @endif>
            <x-dynamic-component :component="$item['icon']" @class(['size-5 shrink-0', 'text-accent' => $active, 'text-zinc-400 group-hover:text-zinc-600 dark:group-hover:text-zinc-200' => ! $active]) />
            {{ __($item['label']) }}
        </a>
    @endforeach
</nav>

<div class="border-t border-zinc-200/80 px-5 py-4 text-xs text-zinc-400 dark:border-white/10">
    {{ config('app.name') }}
</div>
