@extends(\App\Support\Ui\Layout::forRequest())

@section('modal-size', 'lg')

@section('title', $member->name)

@section('content')
    <div class="mx-auto max-w-2xl">
        <a data-page-only href="{{ route('staff.index') }}" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white"><x-heroicon-m-arrow-left class="size-4" />{{ __('Staff') }}</a>
        <h2 data-page-only class="mt-3 text-xl font-semibold tracking-tight">{{ $member->name }}</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $member->email }}</p>

        <x-card class="mt-6 p-6 [#app-modal_&]:mt-4 [#app-modal_&]:p-0 [#app-modal_&]:shadow-none [#app-modal_&]:ring-0">
            <form method="POST" action="{{ route('staff.update', $member->id) }}" class="space-y-6">
                @csrf
                @businessField
                @method('PUT')
                <x-form.role-picker :selected="$role" />

                <label class="flex items-start gap-3 rounded-xl p-3.5 ring-1 ring-zinc-200 dark:ring-white/10">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $isActive)) class="mt-0.5 size-4 rounded border-zinc-300 text-accent accent-accent focus:ring-accent">
                    <span>
                        <span class="block text-sm font-medium">{{ __('Can sign in to this shop') }}</span>
                        <span class="mt-0.5 block text-xs text-zinc-500 dark:text-zinc-400">{{ __('Turn this off when someone leaves. Their past bills stay on record.') }}</span>
                    </span>
                </label>

                <div class="flex justify-end gap-3">
                    <x-button :href="route('staff.index')" variant="secondary" data-modal-close>{{ __('Cancel') }}</x-button>
                    <x-button>{{ __('Save changes') }}</x-button>
                </div>
            </form>
        </x-card>

        @if ($member->id !== auth()->id())
            <x-card data-page-only class="mt-6 flex flex-wrap items-center justify-between gap-4 p-6">
                <div>
                    <h3 class="text-sm font-semibold">{{ __('Remove from this shop') }}</h3>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('They lose access straight away. Their past work stays on record and you can restore them later.') }}</p>
                </div>
                <form method="POST" action="{{ route('staff.destroy', $member->id) }}" data-confirm="{{ __('Remove :name from this shop?', ['name' => $member->name]) }}">
                    @csrf @method('DELETE') @businessField
                    <x-button variant="secondary" class="text-red-600 dark:text-red-400"><x-heroicon-m-user-minus class="size-4" />{{ __('Remove') }}</x-button>
                </form>
            </x-card>
        @endif
    </div>
@endsection
