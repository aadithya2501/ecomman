{{-- Row buttons. Each works as a plain link or form without JavaScript; with it, they open pop-ups. --}}
<div class="flex items-center justify-end gap-1 whitespace-nowrap">
    @isset($view)
        <a href="{{ $view }}" class="row-action" title="{{ __('Open') }}"><x-heroicon-m-arrow-top-right-on-square class="size-4" /><span class="sr-only">{{ __('Open') }}</span></a>
    @endisset
    @isset($edit)
        <a href="{{ $edit }}" data-modal data-modal-size="{{ $editSize ?? 'md' }}" class="row-action" title="{{ __('Edit') }}"><x-heroicon-m-pencil-square class="size-4" /><span class="sr-only">{{ __('Edit') }}</span></a>
    @endisset
    @isset($extra){!! $extra !!}@endisset
    @isset($delete)
        <form method="POST" action="{{ $delete }}" data-ajax data-confirm="{{ $deleteConfirm ?? __('Delete this? You can restore it later.') }}" class="contents">
            @csrf @method('DELETE') @businessField
            <button class="row-action row-action-danger" title="{{ $deleteLabel ?? __('Delete') }}"><x-heroicon-m-trash class="size-4" /><span class="sr-only">{{ $deleteLabel ?? __('Delete') }}</span></button>
        </form>
    @endisset
    @isset($restore)
        <form method="POST" action="{{ $restore }}" data-ajax class="contents">
            @csrf @businessField
            <button class="rounded-lg px-2.5 py-1 text-sm font-medium text-accent hover:bg-accent/10">{{ __('Restore') }}</button>
        </form>
    @endisset
</div>
