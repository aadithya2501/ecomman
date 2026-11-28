import $ from 'jquery';

function close($dropdown) {
    $dropdown.find('[data-dropdown-menu]').attr('hidden', true);
    $dropdown.find('[data-dropdown-button]').attr('aria-expanded', 'false');
}

/** [data-dropdown] > [data-dropdown-button] + [data-dropdown-menu hidden]. Closes on outside click and Esc. */
export function initDropdowns() {
    $(document).on('click', '[data-dropdown-button]', function (event) {
        event.stopPropagation();
        const $dropdown = $(this).closest('[data-dropdown]');
        const $menu = $dropdown.find('[data-dropdown-menu]');
        const opening = $menu.attr('hidden') !== undefined;

        $('[data-dropdown]').not($dropdown).each((_, el) => close($(el)));
        $menu.attr('hidden', opening ? null : true);
        $(this).attr('aria-expanded', opening ? 'true' : 'false');
    });

    $(document).on('click', (event) => {
        if (!$(event.target).closest('[data-dropdown-menu]').length) {
            $('[data-dropdown]').each((_, el) => close($(el)));
        }
    });

    $(document).on('keydown', (event) => {
        if (event.key === 'Escape') $('[data-dropdown]').each((_, el) => close($(el)));
    });
}
