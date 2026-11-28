<header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-zinc-200/80 bg-surface/80 px-4 backdrop-blur-md sm:px-6 lg:px-8 dark:border-white/10 dark:bg-zinc-950/70">
    <button type="button" class="-ml-1 rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 lg:hidden dark:hover:bg-white/5" data-sidebar-open aria-label="{{ __('Open menu') }}">
        <x-heroicon-o-bars-3 class="size-5" />
    </button>

    <h1 class="min-w-0 flex-1 truncate text-base font-semibold tracking-tight">@yield('title', __('Dashboard'))</h1>

    <div class="flex items-center gap-1.5 sm:gap-2">
        @includeIf('partials.business-switcher')
        @include('partials.appearance-menu')
        @include('partials.user-menu')
    </div>
</header>
