@extends('layouts.guest')

@section('title', __('Sign in'))

@section('content')
    <h1 class="text-2xl font-semibold tracking-tight">{{ __('Sign in') }}</h1>
    <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Welcome back. Enter your details to open your shop.') }}</p>

    @if (session('error'))
        <div class="mt-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-600/10 dark:bg-red-500/10 dark:text-red-300">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <label for="email" class="block text-sm font-medium">{{ __('Email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="mt-1.5 block w-full rounded-xl border-0 bg-surface px-3.5 py-2.5 shadow-sm ring-1 ring-zinc-300 placeholder:text-zinc-400 focus:ring-2 focus:ring-accent dark:bg-zinc-900 dark:ring-zinc-700">
            @error('email')<p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="block text-sm font-medium">{{ __('Password') }}</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="mt-1.5 block w-full rounded-xl border-0 bg-surface px-3.5 py-2.5 shadow-sm ring-1 ring-zinc-300 focus:ring-2 focus:ring-accent dark:bg-zinc-900 dark:ring-zinc-700">
        </div>
        <label class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
            <input type="checkbox" name="remember" class="size-4 rounded border-zinc-300 text-accent accent-accent focus:ring-accent dark:border-zinc-600 dark:bg-zinc-900">
            {{ __('Keep me signed in') }}
        </label>
        <button type="submit" class="w-full rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
            {{ __('Sign in') }}
        </button>
    </form>
@endsection
