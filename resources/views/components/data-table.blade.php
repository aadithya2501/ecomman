@props(['source', 'columns', 'page', 'empty' => __('Nothing here yet.'), 'order' => null])
{{--
    A server-side DataTable. The first page is rendered here (fast first paint,
    and the list still shows without JavaScript); the browser then takes over
    paging, sorting and search through $source.
--}}
<div {{ $attributes->class(['dt-card flex min-h-0 flex-1 flex-col overflow-hidden rounded-2xl bg-surface shadow-sm ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10']) }}>
    <table class="dt-table w-full text-left text-sm" data-datatable data-source="{{ $source }}"
           data-columns='@json($columns)' data-total="{{ $page['recordsFiltered'] }}" data-empty="{{ $empty }}"
           @if ($order !== null) data-order='@json($order)' @endif>
        <thead>
            <tr>
                @foreach ($columns as $column)
                    <th class="{{ $column['className'] }}">{{ $column['title'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($page['data'] as $row)
                <tr>
                    @foreach ($columns as $column)
                        <td class="{{ $column['className'] }}">{!! $row[$column['data']] !!}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) }}" class="dt-empty">{{ $empty }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
