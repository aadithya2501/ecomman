<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class UpdateSettingsRequest extends FormRequest
{
    public const FEATURES = ['trade_price', 'serial_numbers', 'warranty'];

    protected function prepareForValidation(): void
    {
        $this->merge(['gstin' => filled($this->input('gstin')) ? strtoupper(trim((string) $this->input('gstin'))) : null]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'gstin' => ['nullable', 'regex:/^[0-9]{2}[A-Z0-9]{13}$/'],
            'state_code' => ['required', 'string', Rule::in(array_keys(config('states')))],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'accent_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', Rule::in(self::FEATURES)],
        ];
    }

    public function messages(): array
    {
        return [
            'gstin.regex' => __('A GSTIN is 15 characters, starting with the 2-digit state code.'),
            'accent_color.regex' => __('Pick a colour like #4f46e5.'),
        ];
    }

    /** GST billing splits tax by the shop's state, so a GSTIN must belong to that state. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $gstin = $this->input('gstin');
            $state = (string) $this->input('state_code');

            if ($validator->errors()->hasAny(['gstin', 'state_code']) || blank($gstin) || str_starts_with($gstin, $state)) {
                return;
            }

            $validator->errors()->add('gstin', __("This GSTIN is for state :gst, but the shop's state is :state. Check both.", [
                'gst' => config('states.'.substr($gstin, 0, 2), substr($gstin, 0, 2)),
                'state' => config("states.{$state}"),
            ]));
        }];
    }
}
