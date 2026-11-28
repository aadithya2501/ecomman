import $ from 'jquery';

/** Mobile slide-over sidebar: [data-sidebar-open], [data-sidebar-close], #mobile-sidebar. */
export function initSidebar() {
    const $panel = $('#mobile-sidebar');

    const open = () => { $panel.removeAttr('hidden'); $('body').addClass('overflow-hidden'); };
    const shut = () => { $panel.attr('hidden', true); $('body').removeClass('overflow-hidden'); };

    $('[data-sidebar-open]').on('click', open);
    $panel.on('click', '[data-sidebar-close]', shut);
    $(document).on('keydown', (event) => { if (event.key === 'Escape') shut(); });
}
