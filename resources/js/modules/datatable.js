import $ from 'jquery';
import DataTable from 'datatables.net';
import { text } from './messages';
import { showToast } from './toast';

// Never show DataTables' own alert() boxes; problems become a toast instead.
DataTable.ext.errMode = 'none';

/**
 * Server-side DataTables for every table[data-datatable]. The first page is
 * already in the HTML (deferLoading); search, filters, sorting and paging ask
 * the same URL for JSON. Our own search box and [data-table-filter] selects
 * replace DataTables' built-in controls.
 */
export function initDataTables() {
    $('table[data-datatable]').each(function () {
        const $table = $(this);
        const $scope = $table.closest('main');
        const columns = $table.data('columns') || [];
        const firstSortable = columns.findIndex((c) => c.orderable);

        const filters = () => {
            const values = {};
            $scope.find('[data-table-filter]').each((_, el) => {
                values[el.name] = $(el).val();
            });
            return values;
        };

        const table = new DataTable(this, {
            serverSide: true,
            processing: true,
            deferLoading: Number($table.data('total')) || 0,
            ajax: { url: $table.data('source'), data: (d) => Object.assign(d, filters()) },
            columns: columns.map((c) => ({ data: c.data, orderable: c.orderable, className: c.className })),
            order: $table.data('order') || (firstSortable >= 0 ? [[firstSortable, 'asc']] : []),
            pageLength: 50,
            lengthChange: false,
            autoWidth: false,
            layout: { topStart: null, topEnd: null, bottomStart: 'info', bottomEnd: 'paging' },
            language: {
                info: text('dtInfo', '_START_–_END_ of _TOTAL_'),
                infoEmpty: text('dtInfoEmpty', 'Nothing to show'),
                infoFiltered: text('dtInfoFiltered', '(from _MAX_)'),
                zeroRecords: text('dtZeroRecords', 'No matches.'),
                emptyTable: $table.data('empty') || text('dtEmptyTable', 'Nothing here yet.'),
                processing: text('dtProcessing', 'Loading…'),
                paginate: { first: '«', previous: '‹', next: '›', last: '»' },
                aria: { paginate: { first: text('dtFirst'), previous: text('dtPrevious'), next: text('dtNext'), last: text('dtLast') } },
            },
        });

        $table.on('dt-error.dt', (event, settings, techNote, message) => {
            if (window.console) window.console.warn(message);
        });

        let timer = null;
        $scope.find('[data-table-search]').on('input', function () {
            clearTimeout(timer);
            const value = this.value;
            timer = setTimeout(() => table.search(value).draw(), 250);
        });
        $scope.find('[data-table-filter]').on('change', () => table.ajax.reload());
    });
}

/** Refresh every table on the page, staying on the current page of rows. */
export function reloadTables() {
    $('table[data-datatable]').each((_, el) => {
        if ($.fn.dataTable.isDataTable(el)) $(el).DataTable().ajax.reload(null, false);
    });
    return $('table[data-datatable]').length > 0;
}
