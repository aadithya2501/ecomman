@props(['selected' => null])
@php($selected = old('role', $selected))
<fieldset>
    <legend class="text-sm font-medium">{{ __('Role') }}</legend>
    <div class="mt-2 grid gap-2 sm:grid-cols-2">
        @foreach (config('kada_permissions.labels') as $key => $label)
            <label class="relative flex cursor-pointer gap-3 rounded-xl p-3.5 ring-1 ring-zinc-200 transition hover:bg-zinc-50 has-[:checked]:bg-accent/5 has-[:checked]:ring-2 has-[:checked]:ring-accent dark:ring-white/10 dark:hover:bg-white/5">
                <input type="radio" name="role" value="{{ $key }}" @checked($selected === $key) class="mt-0.5 size-4 border-zinc-300 text-accent accent-accent focus:ring-accent">
                <span>
                    <span class="block text-sm font-medium">{{ __($label) }}</span>
                    <span class="mt-0.5 block text-xs text-zinc-500 dark:text-zinc-400">{{ __(config("kada_permissions.descriptions.{$key}")) }}</span>
                </span>
            </label>
        @endforeach
    </div>
    @error('role')<p class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
</fieldset>
