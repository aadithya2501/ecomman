@extends('layouts.app')

@section('title', __('Add staff'))

@section('content')
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('staff.index') }}" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white"><x-heroicon-m-arrow-left class="size-4" />{{ __('Staff') }}</a>
        <h2 class="mt-3 text-xl font-semibold tracking-tight">{{ __('Add staff') }}</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('If they already have an account, use the same email and we will add them to this shop. Their password stays the same.') }}</p>

        <x-card class="mt-6 p-6">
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
                    <x-button :href="route('staff.index')" variant="secondary">{{ __('Cancel') }}</x-button>
                    <x-button>{{ __('Add staff') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
