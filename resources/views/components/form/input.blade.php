@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])
<div>
    <label for="{{ $name }}" class="block text-sm font-medium">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old(str_replace(['[', ']'], ['.', ''], $name), $value) }}"
        {{ $attributes->class(['mt-1.5 block w-full rounded-xl border-0 bg-surface px-3.5 py-2.5 text-sm shadow-sm ring-1 ring-zinc-300 placeholder:text-zinc-400 focus:ring-2 focus:ring-accent dark:bg-zinc-900 dark:ring-zinc-700']) }}>
    @if ($hint)<p class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>@endif
    @error(str_replace(['[', ']'], ['.', ''], $name))<p data-server-error class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
</div>
