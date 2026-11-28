{{-- Light / dark / match device, plus a colour palette. Saved per person. --}}
<div class="relative" data-dropdown>
    <button type="button" data-dropdown-button aria-expanded="false" aria-haspopup="true" title="{{ __('Appearance') }}"
            class="rounded-xl p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white">
        <x-heroicon-o-swatch class="size-5" />
        <span class="sr-only">{{ __('Appearance') }}</span>
    </button>
    <div class="absolute right-0 mt-2 w-72 rounded-2xl bg-surface p-3 shadow-lg ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10"
         data-dropdown-menu data-appearance data-url="{{ route('theme.update') }}" hidden>
        <p class="px-1 text-xs font-medium uppercase tracking-wide text-zinc-400">{{ __('Mode') }}</p>
        <div class="mt-2 grid grid-cols-3 gap-1 rounded-xl bg-zinc-100 p-1 dark:bg-white/5">
            @foreach (['light' => ['heroicon-o-sun', __('Light')], 'dark' => ['heroicon-o-moon', __('Dark')], 'system' => ['heroicon-o-computer-desktop', __('Auto')]] as $mode => [$icon, $label])
                <button type="button" data-theme-option="{{ $mode }}" aria-pressed="{{ $theme === $mode ? 'true' : 'false' }}"
                        class="flex flex-col items-center gap-1 rounded-lg py-2 text-xs font-medium text-zinc-500 transition hover:text-zinc-900 aria-pressed:bg-surface aria-pressed:text-zinc-900 aria-pressed:shadow-sm dark:text-zinc-400 dark:hover:text-white dark:aria-pressed:bg-zinc-800 dark:aria-pressed:text-white">
                    <x-dynamic-component :component="$icon" class="size-4" />{{ $label }}
                </button>
            @endforeach
        </div>

        <p class="mt-4 px-1 text-xs font-medium uppercase tracking-wide text-zinc-400">{{ __('Colours') }}</p>
        <div class="mt-2 space-y-1">
            @foreach (config('palettes') as $key => $option)
                <button type="button" data-palette-option="{{ $key }}" aria-pressed="{{ $palette === $key ? 'true' : 'false' }}"
                        class="group flex w-full items-center gap-3 rounded-xl px-2 py-2 text-left text-sm transition hover:bg-zinc-100 aria-pressed:bg-accent/10 dark:hover:bg-white/5">
                    <span class="flex gap-1">
                        @foreach ($option['swatches'] as $colour)
                            <span class="size-4 rounded-full shadow-[0_0_0_1.5px_rgb(0_0_0/0.18)] dark:shadow-[0_0_0_1.5px_rgb(255_255_255/0.25)]" style="background: {{ $colour }}"></span>
                        @endforeach
                    </span>
                    <span class="flex-1 font-medium">{{ __($option['label']) }}</span>
                    <x-heroicon-m-check class="size-4 text-accent opacity-0 group-aria-pressed:opacity-100" />
                </button>
            @endforeach
        </div>
    </div>
</div>
