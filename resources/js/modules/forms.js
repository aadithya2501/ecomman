import $ from 'jquery';
import { initSerialInputs } from './serial-inputs';

/**
 * Small behaviours inside forms, for the page or a pop-up just opened:
 * serial-number boxes, the adjust form's add/remove switch.
 */
export function initFormWidgets(root = document) {
    initSerialInputs(root);

    // Adjust stock: new-serial boxes when adding, the in-stock picker when removing.
    $(root).find('form').has('[data-adjust-serials]').each(function () {
        const $form = $(this);
        const $direction = $form.find('input[name="direction"]');
        const sync = () => {
            const dir = $direction.filter(':checked').val();
            $form.find('[data-adjust-serials]').each(function () {
                const active = $(this).data('adjust-serials') === dir;
                $(this).prop('hidden', !active).find('input').prop('disabled', !active);
            });
        };
        $direction.on('change', sync);
        $form.find('[name="quantity"]').on('input', sync);
        sync();
    });
}

/** Settings: preview the brand colour while picking it. */
export function initAccentPreview() {
    $(document).on('input', '[data-accent-picker]', function () {
        $('[data-accent-preview]').css('--accent', this.value);
    });
}
