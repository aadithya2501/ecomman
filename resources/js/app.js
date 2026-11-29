import $ from 'jquery';
import { initThemeToggle } from './modules/theme';
import { initDropdowns } from './modules/dropdown';
import { initSidebar } from './modules/sidebar';
import { initTableSearch } from './modules/table-search';
import { initFormWidgets, initAccentPreview } from './modules/forms';
import { initValidation } from './modules/validation';
import { initDataTables } from './modules/datatable';
import { initModals } from './modules/modal';
import { initShortcuts } from './modules/shortcuts';
import { showToast } from './modules/toast';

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

// The shop was switched in another tab: say so and reload into the current shop.
$(document).ajaxError((event, xhr) => {
    if (xhr.status !== 409) return;
    let message = '';
    try {
        message = (xhr.responseJSON || JSON.parse(xhr.responseText)).message;
    } catch (e) {
        message = '';
    }
    showToast(message, 'error');
    setTimeout(() => window.location.reload(), 2500);
});

$(() => {
    initThemeToggle();
    initDropdowns();
    initSidebar();
    initTableSearch();
    initFormWidgets();
    initAccentPreview();
    initValidation();
    initDataTables();
    initModals();
    initShortcuts();
});
