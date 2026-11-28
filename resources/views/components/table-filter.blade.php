@props(['name', 'options'])
{{-- A select that filters the DataTable on this page (sent with every table request). --}}
<select name="{{ $name }}" data-table-filter aria-label="{{ $attributes->get('aria-label') }}"
        class="rounded-xl border-0 bg-surface py-2 pl-3 pr-8 text-sm shadow-sm ring-1 ring-zinc-200 focus:ring-2 focus:ring-accent dark:bg-zinc-900 dark:ring-white/10">
    @foreach ($options as $value => $label)
        <option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $label }}</option>
    @endforeach
</select>
