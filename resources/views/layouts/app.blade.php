<!DOCTYPE html>
<html lang="en" class="{{ $theme === 'dark' ? 'dark' : '' }}" data-theme="{{ $theme }}" data-palette="{{ $palette }}" style="--accent: {{ $currentBusiness?->accent_color ?? '#4f46e5' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($currentBusiness)
        <meta name="business-id" content="{{ $currentBusiness->id }}">
    @endif
    <title>@hasSection('title')@yield('title') · @endif{{ $currentBusiness?->name ?? config('app.name') }}</title>
    @if ($theme === 'system')
        <script>
            try {
                if (window.matchMedia('(prefers-color-scheme: dark)').matches) document.documentElement.classList.add('dark');
            } catch (e) {}
        </script>
    @endif
    @include('partials.validation-messages')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full min-h-screen bg-zinc-50 font-sans text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
    {{-- Mobile slide-over --}}
    <div id="mobile-sidebar" class="relative z-50 lg:hidden" hidden>
        <div class="fixed inset-0 bg-zinc-950/50 backdrop-blur-sm" data-sidebar-close></div>
        <div class="fixed inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-surface shadow-xl dark:bg-zinc-900">
            <button type="button" class="absolute right-3 top-4 rounded-lg p-1.5 text-zinc-500 hover:bg-zinc-100 dark:hover:bg-zinc-800" data-sidebar-close aria-label="{{ __('Close menu') }}">
                <x-heroicon-o-x-mark class="size-5" />
            </button>
            @include('partials.sidebar')
        </div>
    </div>

    {{-- Desktop sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-[260px] flex-col border-r border-zinc-200/80 bg-surface lg:flex dark:border-white/10 dark:bg-zinc-900">
        @include('partials.sidebar')
    </aside>

    <div class="lg:pl-[260px]">
        @if ($viewingAsAdmin)
            <div class="flex items-center justify-center gap-3 bg-zinc-900 px-4 py-2 text-sm text-white dark:bg-white dark:text-zinc-900">
                <x-heroicon-o-eye class="size-4 shrink-0" />
                <span class="truncate">{{ __('Viewing :name as platform admin', ['name' => $currentBusiness->name]) }}</span>
                <a href="{{ route('platform.businesses.index') }}" class="shrink-0 font-semibold underline underline-offset-2">{{ __('Exit') }}</a>
            </div>
        @endif
        @include('partials.topbar')

        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</body>
</html>
