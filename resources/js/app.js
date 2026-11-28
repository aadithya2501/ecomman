import $ from 'jquery';
import { initThemeToggle } from './modules/theme';
import { initDropdowns } from './modules/dropdown';
import { initSidebar } from './modules/sidebar';
import { initTableSearch } from './modules/table-search';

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
});
