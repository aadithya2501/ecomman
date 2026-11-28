@extends(\App\Support\Ui\Layout::forRequest())

@section('modal-size', 'lg')

@section('title', __('Add staff'))

@section('content')
    <div class="mx-auto max-w-2xl">
        <a data-page-only href="{{ route('staff.index') }}" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white"><x-heroicon-m-arrow-left class="size-4" />{{ __('Staff') }}</a>
        <h2 data-page-only class="mt-3 text-xl font-semibold tracking-tight">{{ __('Add staff') }}</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400 [#app-modal_&]:mt-0">{{ __('If they already have an account, use the same email and we will add them to this shop. Their password stays the same.') }}</p>

        <x-card class="mt-6 p-6 [#app-modal_&]:mt-4 [#app-modal_&]:p-0 [#app-modal_&]:shadow-none [#app-modal_&]:ring-0">
            <form method="POST" action="{{ route('staff.store') }}" class="space-y-5">
                @csrf
                @businessField
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form.input name="name" :label="__('Name')" required maxlength="255" autocomplete="off" />
                    <x-form.input name="email" type="email" :label="__('Email')" required maxlength="255" autocomplete="off" />
                </div>
                <x-form.input name="password" type="password" minlength="8" :label="__('Password')" :hint="__('At least 8 characters. Not needed if they already have an account.')" autocomplete="new-password" />
                <x-form.role-picker selected="cashier" />
                <div class="flex justify-end gap-3 pt-2">
                    <x-button :href="route('staff.index')" variant="secondary" data-modal-close>{{ __('Cancel') }}</x-button>
                    <x-button>{{ __('Add staff') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
