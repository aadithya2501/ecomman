import $ from 'jquery';

/** <input data-table-search="#list"> hides rows of #list whose [data-search] text doesn't match. */
export function initTableSearch() {
    $('[data-table-search]').on('input', function () {
        const term = $(this).val().toString().trim().toLowerCase();
        const $rows = $($(this).data('table-search')).find('[data-search]');

        $rows.each((_, row) => {
            $(row).toggle(term === '' || String($(row).data('search')).toLowerCase().includes(term));
        });
    });
}
