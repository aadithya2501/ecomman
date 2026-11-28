@php($user = auth()->user())
<div class="relative" data-dropdown>
    <button type="button" class="flex items-center gap-2 rounded-xl p-1 pr-2 transition hover:bg-zinc-100 dark:hover:bg-white/5" data-dropdown-button aria-expanded="false" aria-haspopup="true">
        <span class="grid size-8 place-items-center rounded-full bg-zinc-900 text-xs font-semibold text-white dark:bg-white dark:text-zinc-900">
            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
        </span>
        <x-heroicon-m-chevron-down class="hidden size-4 text-zinc-400 sm:block" />
    </button>
    <div class="absolute right-0 mt-2 w-64 origin-top-right rounded-2xl bg-surface p-1.5 shadow-lg ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10" data-dropdown-menu hidden>
        <div class="px-3 py-2.5">
            <p class="truncate text-sm font-medium">{{ $user->name }}</p>
            <p class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $user->email }}</p>
            @if ($roleLabel)
                <span class="mt-2 inline-flex rounded-full bg-accent/10 px-2 py-0.5 text-xs font-medium text-accent">{{ $roleLabel }}</span>
            @endif
        </div>
        <div class="my-1 h-px bg-zinc-100 dark:bg-white/10"></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-white/5">
                <x-heroicon-o-arrow-right-start-on-rectangle class="size-4" />
                {{ __('Sign out') }}
            </button>
        </form>
    </div>
</div>
