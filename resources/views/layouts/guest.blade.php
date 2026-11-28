<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <script>
        try {
            if (window.matchMedia('(prefers-color-scheme: dark)').matches) document.documentElement.classList.add('dark');
        } catch (e) {}
    </script>
    @include('partials.validation-messages')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-surface font-sans text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
    <div class="flex min-h-full">
        <aside class="relative hidden w-1/2 overflow-hidden bg-accent lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="absolute inset-0 bg-gradient-to-br from-white/10 via-transparent to-black/30"></div>
            <div class="relative flex items-center gap-3 text-white">
                <span class="grid size-10 place-items-center rounded-xl bg-white/15 text-lg font-semibold ring-1 ring-white/25">K</span>
                <span class="text-xl font-semibold tracking-tight">{{ config('app.name') }}</span>
            </div>
            <div class="relative max-w-md text-white">
                <p class="text-3xl font-semibold leading-tight tracking-tight">{{ __('Billing, stock and staff for your shop — in one place.') }}</p>
                <p class="mt-4 text-white/75">{{ __('Built for stationery, plumbing, electrical and electronics stores.') }}</p>
            </div>
            <p class="relative text-sm text-white/60">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
        </aside>
        <main class="flex flex-1 items-center justify-center px-4 py-12 sm:px-6 lg:px-12">
            <div class="w-full max-w-sm">@yield('content')</div>
        </main>
    </div>
</body>
</html>
