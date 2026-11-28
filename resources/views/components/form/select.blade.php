@props(['name', 'label', 'options' => [], 'selected' => null, 'placeholder' => null, 'hint' => null, 'optionData' => []])
<div>
    <label for="{{ $name }}" class="block text-sm font-medium">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}"
        {{ $attributes->class(['mt-1.5 block w-full rounded-xl border-0 bg-surface py-2.5 pl-3.5 pr-8 text-sm shadow-sm ring-1 ring-zinc-300 focus:ring-2 focus:ring-accent dark:bg-zinc-900 dark:ring-zinc-700']) }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @foreach ($optionData[$value] ?? [] as $key => $data) data-{{ $key }}="{{ $data }}" @endforeach @selected((string) old($name, $selected) === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
    @if ($hint)<p class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>@endif
    @error($name)<p data-server-error class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
</div>
