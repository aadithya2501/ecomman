@if (auth()->user()->is_super_admin && Route::has('platform.businesses.index'))
    <a href="{{ route('platform.businesses.index') }}"
       class="hidden items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-zinc-600 ring-1 ring-zinc-200 transition hover:bg-zinc-100 sm:flex dark:text-zinc-300 dark:ring-white/10 dark:hover:bg-white/5">
        <x-heroicon-o-building-storefront class="size-4" />{{ __('All shops') }}
    </a>
@elseif ($switchableBusinesses->count() > 1)
    <div class="relative" data-dropdown>
        <button type="button" data-dropdown-button aria-expanded="false" aria-haspopup="true"
                class="flex items-center gap-2 rounded-xl px-2.5 py-2 text-sm font-medium text-zinc-700 ring-1 ring-zinc-200 transition hover:bg-zinc-100 dark:text-zinc-200 dark:ring-white/10 dark:hover:bg-white/5">
            <span class="size-2.5 rounded-full bg-accent"></span>
            <span class="hidden max-w-40 truncate sm:inline">{{ $currentBusiness->name }}</span>
            <x-heroicon-m-chevron-up-down class="size-4 text-zinc-400" />
            <span class="sr-only">{{ __('Switch shop') }}</span>
        </button>
        <div class="absolute right-0 mt-2 w-72 rounded-2xl bg-surface p-1.5 shadow-lg ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10" data-dropdown-menu hidden>
            <p class="px-3 pb-1 pt-2 text-xs font-medium uppercase tracking-wide text-zinc-400">{{ __('Switch shop') }}</p>
            @foreach ($switchableBusinesses as $shop)
                <form method="POST" action="{{ route('business.switch') }}">
                    @csrf
                    <input type="hidden" name="business_id" value="{{ $shop->id }}">
                    <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-sm hover:bg-zinc-100 dark:hover:bg-white/5"
                            @if ($shop->id === $currentBusiness->id) aria-current="true" @endif>
                        <span class="size-2.5 shrink-0 rounded-full" style="background: {{ $shop->accent_color }}"></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium">{{ $shop->name }}</span>
                            <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ __($shop->type()->label) }}</span>
                        </span>
                        @if ($shop->id === $currentBusiness->id)
                            <x-heroicon-m-check class="size-4 shrink-0 text-accent" />
                        @endif
                    </button>
                </form>
            @endforeach
        </div>
    </div>
@endif
