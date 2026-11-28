{{-- One pop-up for the whole app; resources/js/modules/modal.js fills it. --}}
<div id="app-modal" class="fixed inset-0 z-50" hidden>
    <div class="absolute inset-0 bg-zinc-950/40 backdrop-blur-[2px]" data-modal-close></div>
    <div data-modal-panel role="dialog" aria-modal="true" aria-labelledby="app-modal-title"
         class="absolute flex flex-col bg-surface shadow-2xl ring-1 ring-zinc-900/10 dark:bg-zinc-900 dark:ring-white/10">
        <div class="flex shrink-0 items-center justify-between gap-4 border-b border-zinc-100 px-5 py-4 dark:border-white/5">
            <h2 id="app-modal-title" class="truncate text-base font-semibold"></h2>
            <button type="button" data-modal-close class="rounded-lg p-1.5 text-zinc-500 hover:bg-zinc-100 dark:hover:bg-white/5" aria-label="{{ __('Close') }}">
                <x-heroicon-o-x-mark class="size-5" />
            </button>
        </div>
        <div data-modal-body class="min-h-0 flex-1 overflow-y-auto px-5 py-5"></div>
    </div>
</div>
