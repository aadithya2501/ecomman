{{-- Browser validation messages, from lang/en.json. Read by resources/js/modules/validation.js. --}}
@php($validationMessages = [
    'required' => __('Please fill this in.'),
    'email' => __('Enter a valid email address.'),
    'maxlength' => __('Keep this to {0} characters or fewer.'),
    'minlength' => __('Use at least {0} characters.'),
    'number' => __('Enter a number.'),
    'min' => __('Enter {0} or more.'),
    'max' => __('Enter {0} or less.'),
    'money' => __('Enter an amount like 1250 or 1,250.50.'),
    'quantity' => __('Enter a number with up to 3 decimals.'),
    'quantityWhole' => __('This unit is counted in whole numbers.'),
    'positive' => __('Enter a number above zero.'),
    'hsn' => __('An HSN code has 4, 6 or 8 digits.'),
    'gstin' => __('A GSTIN is 15 characters, starting with the 2-digit state code.'),
    'gstinState' => __("This GSTIN's first two digits don't match the shop's state."),
    'hexcolor' => __('Pick a colour like #4f46e5.'),
    'unitcode' => __('Use a short code of letters and numbers, like pcs or m.'),
    'sku' => __('Use letters, numbers, dashes and underscores only.'),
])
<script type="application/json" id="validation-messages">{!! json_encode($validationMessages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
