import $ from 'jquery';
import { initThemeToggle } from './modules/theme';
import { initDropdowns } from './modules/dropdown';
import { initSidebar } from './modules/sidebar';
import { initTableSearch } from './modules/table-search';
import { initSerialInputs } from './modules/serial-inputs';
import { initValidation } from './modules/validation';

window.$ = window.jQuery = $;

const businessId = $('meta[name="business-id"]').attr('content');

$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
        // Lets the server refuse a write from a tab that was opened for another shop.
        ...(businessId ? { 'X-Business-Id': businessId } : {}),
    },
});

$(() => {
    initThemeToggle();
    initDropdowns();
    initSidebar();
    initTableSearch();
    initSerialInputs();
    initValidation();
});

// Adjust form: show new-serial boxes when adding, the in-stock picker when removing.
$(() => {
    const $direction = $('input[name="direction"]');
    if (!$('[data-adjust-serials]').length) return;
    const sync = () => {
        const dir = $direction.filter(':checked').val();
        $('[data-adjust-serials]').each(function () {
            const active = $(this).data('adjust-serials') === dir;
            $(this).prop('hidden', !active).find('input').prop('disabled', !active);
        });
    };
    $direction.on('change', sync);
    $('#quantity').on('input', sync);
    sync();
});

// Settings: preview the brand colour while picking it.
$(() => {
    $('[data-accent-picker]').on('input', function () {
        $('[data-accent-preview]').css('--accent', this.value);
    });
});

// Forms with data-confirm ask before submitting (deletes, removals).
$(() => {
    $(document).on('submit', 'form[data-confirm]', function (event) {
        if (!window.confirm($(this).data('confirm'))) event.preventDefault();
    });
});
