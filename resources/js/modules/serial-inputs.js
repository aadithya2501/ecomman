import $ from 'jquery';

const MAX_ROWS = 500;

/**
 * <div data-serial-inputs data-quantity-input="#quantity" [data-enabled-by="#track_serials"] data-old='["A"]'>
 * Keeps one serial text box per unit as the quantity changes, preserving what was typed.
 */
export function initSerialInputs(root = document) {
    $(root).find('[data-serial-inputs]').each(function () {
        const $wrap = $(this);
        if ($wrap.data('serial-ready')) return;
        $wrap.data('serial-ready', true);
        const $list = $wrap.find('[data-serial-list]');
        const $form = $wrap.closest('form');
        const $qty = $form.find($wrap.data('quantity-input'));
        const $toggle = $wrap.data('enabled-by') ? $form.find($wrap.data('enabled-by')) : null;
        const old = $wrap.data('old') || [];
        const placeholder = $wrap.data('placeholder') || '';

        const render = () => {
            const enabled = !$toggle || $toggle.is(':checked');
            const count = enabled ? Math.min(Math.max(parseInt($qty.val(), 10) || 0, 0), MAX_ROWS) : 0;
            const typed = $list.find('input').map((_, el) => el.value).get();

            $list.empty();
            for (let i = 0; i < count; i++) {
                $('<input>', {
                    type: 'text',
                    name: 'serials[]',
                    value: typed[i] ?? old[i] ?? '',
                    placeholder: `${placeholder} ${i + 1}`,
                    autocomplete: 'off',
                    class: 'block w-full rounded-xl border-0 bg-white px-3.5 py-2 font-mono text-sm uppercase shadow-sm ring-1 ring-zinc-300 focus:ring-2 focus:ring-accent dark:bg-zinc-900 dark:ring-zinc-700',
                }).appendTo($list);
            }
            $wrap.prop('hidden', count === 0);
        };

        $qty.on('input', render);
        if ($toggle) $toggle.on('change', render);
        render();
    });
}
