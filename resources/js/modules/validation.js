import $ from 'jquery';
import 'jquery-validation';

/*
 * Browser-side checks before a form is sent. Rules come from HTML attributes
 * (required, maxlength, type="email", data-rule-*), messages from the page's
 * #validation-messages JSON (lang/en.json). The server repeats every check.
 */

const ERROR_RING = ['!ring-2', '!ring-red-500'];

function messages() {
    try {
        return JSON.parse($('#validation-messages').text() || '{}');
    } catch (e) {
        return {};
    }
}

const OPTIONS = {
    ignore: ':hidden:not([data-validate-hidden]), [disabled]',
    errorElement: 'p',
    // The plugin also puts errorClass on the invalid input, so keep it a bare marker.
    errorClass: 'js-error',
    validClass: '',
    errorPlacement($error, $element) {
        $error.addClass('mt-1.5 text-sm text-red-600 dark:text-red-400');
        // Inside the field's own wrapper: an explicit [data-field], else the
        // nearest div or fieldset, but never outside the field's own form.
        const $form = $element.closest('form');
        let $wrapper = $element.closest('[data-field]');
        if (!$wrapper.length) $wrapper = $element.closest('fieldset, div');
        if (!$wrapper.length || !$.contains($form[0], $wrapper[0])) $wrapper = $element.parent();
        $error.appendTo($wrapper);
    },
    highlight(element) {
        $(element).addClass(ERROR_RING).attr('aria-invalid', 'true');
    },
    unhighlight(element) {
        $(element).removeClass(ERROR_RING).removeAttr('aria-invalid');
    },
    onfocusout(element) {
        if (!this.checkable(element)) this.element(element);
    },
};

/** Attach validation to every POST form inside $root (the page, or a pop-up just opened). */
export function validateForms($root) {
    if (!$.validator) return;
    $($root).find('form').not('[method="GET"], [method="get"], [data-skip-validation], [data-ajax]').each(function () {
        if (!$(this).data('validator')) $(this).validate(OPTIONS);
    });
}

/** Does this field's unit allow decimals? data-decimals="1|0", or the selected option of data-decimals-from. */
function allowsDecimals(element) {
    const $el = $(element);
    const from = $el.data('decimals-from');
    if (from) {
        const $source = $(from);
        const value = $source.is('select') ? $source.find('option:selected').data('decimals') : $source.data('decimals');
        return String(value) === '1';
    }
    return String($el.data('decimals')) === '1';
}

function addMethods(text) {
    const v = $.validator;
    const fmt = (key, fallback) => text[key] || fallback;

    // Same as App\Support\Money::parse: ₹, commas and spaces ignored; up to 2 decimals.
    v.addMethod('money', function (value, element) {
        return this.optional(element) || /^\d{1,12}(\.\d{1,2})?$/.test(value.replace(/[₹,\s ]/g, ''));
    }, fmt('money', 'Enter an amount like 1250 or 1,250.50.'));

    // Same as App\Support\Quantity::parse, with the unit deciding decimals.
    v.addMethod('quantity', function (value, element) {
        if (this.optional(element)) return true;
        const match = /^-?\d{1,12}(?:\.(\d{1,3}))?$/.exec(value.trim());
        if (!match) return false;
        return allowsDecimals(element) || !match[1] || /^0+$/.test(match[1]);
    }, function (_, element) {
        return allowsDecimals(element) ? fmt('quantity', 'Enter a number with up to 3 decimals.') : fmt('quantityWhole', 'This unit is counted in whole numbers.');
    });

    v.addMethod('positive', function (value, element) {
        return this.optional(element) || parseFloat(value) > 0;
    }, fmt('positive', 'Enter a number above zero.'));

    v.addMethod('hsn', function (value, element) {
        return this.optional(element) || /^(\d{4}|\d{6}|\d{8})$/.test(value.trim());
    }, fmt('hsn', 'An HSN code has 4, 6 or 8 digits.'));

    v.addMethod('gstin', function (value, element) {
        if (this.optional(element)) return true;
        const gstin = value.trim().toUpperCase();
        if (!/^[0-9]{2}[A-Z0-9]{13}$/.test(gstin)) return false;
        const state = $(element).data('gstin-state');
        return !state || !$(state).val() || gstin.startsWith($(state).val());
    }, function (_, element) {
        // Message functions receive (rule parameters, element), not the value.
        return /^[0-9]{2}[A-Z0-9]{13}$/.test(String($(element).val()).trim().toUpperCase())
            ? fmt('gstinState', "This GSTIN's first two digits don't match the shop's state.")
            : fmt('gstin', 'A GSTIN is 15 characters, starting with the 2-digit state code.');
    });

    v.addMethod('hexcolor', function (value, element) {
        return this.optional(element) || /^#[0-9a-fA-F]{6}$/.test(value);
    }, fmt('hexcolor', 'Pick a colour like #4f46e5.'));

    v.addMethod('unitcode', function (value, element) {
        return this.optional(element) || /^[a-z][a-z0-9]{0,11}$/i.test(value.trim());
    }, fmt('unitcode', 'Use a short code of letters and numbers, like pcs or m.'));

    v.addMethod('sku', function (value, element) {
        return this.optional(element) || /^[A-Za-z0-9_-]+$/.test(value.trim());
    }, fmt('sku', 'Use letters, numbers, dashes and underscores only.'));

    $.extend(v.messages, {
        required: fmt('required', 'Please fill this in.'),
        email: fmt('email', 'Enter a valid email address.'),
        maxlength: v.format(fmt('maxlength', 'Keep this to {0} characters or fewer.')),
        minlength: v.format(fmt('minlength', 'Use at least {0} characters.')),
        number: fmt('number', 'Enter a number.'),
        min: v.format(fmt('min', 'Enter {0} or more.')),
        max: v.format(fmt('max', 'Enter {0} or less.')),
    });
}

export function initValidation() {
    if (!$.validator) return;
    addMethods(messages());

    validateForms(document);

    // A server error under a field goes away once the person edits that field.
    // Clearing on input (not on blur) also stops the Save button jumping away
    // from the pointer when an error line disappears mid-click.
    $(document).on('input change', 'input, select, textarea', function () {
        const $wrapper = $(this).closest('[data-field], div, fieldset');
        $wrapper.find('[data-server-error]').remove();
        if ($(this).attr('aria-invalid')) {
            $wrapper.find('p.js-error').hide();
            $(this).removeClass(ERROR_RING).removeAttr('aria-invalid');
        }
    });

    // Re-check quantities when their unit changes.
    $(document).on('change', 'select', function () {
        const id = this.id ? `#${this.id}` : null;
        const name = this.name ? `select[name="${this.name}"]` : null;
        $('[data-decimals-from]').filter(function () {
            const from = $(this).data('decimals-from');
            return (from === id || from === name) && $(this).val();
        }).each(function () {
            $(this).valid();
        });
    });
}
