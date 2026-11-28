@extends('layouts.app')

@section('title', __('Settings'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <h2 class="text-xl font-semibold tracking-tight">{{ __('Settings') }}</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Your shop\'s details, as they will appear on bills.') }}</p>

        <form method="POST" action="{{ route('settings.update') }}" class="mt-6 space-y-6">
            @csrf @method('PUT') @businessField

            @include('settings._fields')

            <div class="flex justify-end"><x-button>{{ __('Save settings') }}</x-button></div>
        </form>
    </div>
@endsection
