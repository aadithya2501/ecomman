<button type="button"
        class="rounded-xl p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-white/5 dark:hover:text-white"
        data-theme-toggle
        data-url="{{ route('theme.update') }}"
        data-label-light="{{ __('Theme: light') }}"
        data-label-dark="{{ __('Theme: dark') }}"
        data-label-system="{{ __('Theme: match device') }}"
        aria-label="{{ ['light' => __('Theme: light'), 'dark' => __('Theme: dark'), 'system' => __('Theme: match device')][$theme] }}"
        title="{{ __('Change theme') }}">
    <x-heroicon-o-sun class="size-5" data-theme-icon="light" />
    <x-heroicon-o-moon class="size-5" data-theme-icon="dark" />
    <x-heroicon-o-computer-desktop class="size-5" data-theme-icon="system" />
</button>
