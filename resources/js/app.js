import $ from 'jquery';
import { initThemeToggle } from './modules/theme';
import { initDropdowns } from './modules/dropdown';
import { initSidebar } from './modules/sidebar';

window.$ = window.jQuery = $;

$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
    },
});

$(() => {
    initThemeToggle();
    initDropdowns();
    initSidebar();
});
