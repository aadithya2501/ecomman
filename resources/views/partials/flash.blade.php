@if (session('status'))
    <div class="mb-6 flex items-center gap-2 rounded-2xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-600/10 dark:bg-emerald-500/10 dark:text-emerald-300" role="status">
        <x-heroicon-o-check-circle class="size-5 shrink-0" />{{ session('status') }}
    </div>
@endif
@if (session('error'))
    <div class="mb-6 flex items-center gap-2 rounded-2xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-600/10 dark:bg-red-500/10 dark:text-red-300" role="alert">
        <x-heroicon-o-exclamation-triangle class="size-5 shrink-0" />{{ session('error') }}
    </div>
@endif
