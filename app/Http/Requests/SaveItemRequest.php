<?php

namespace App\Http\Requests;

use App\Models\Business;
use App\Models\Item;
use App\Rules\MoneyRule;
use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveItemRequest extends FormRequest
{
    public function rules(): array
    {
        $item = $this->route('item');

        return self::rulesFor(app(CurrentBusiness::class)->require(), $item instanceof Item ? $item : null);
    }

    /**
     * Item rules, shared with the spreadsheet import. Quantities (reorder level,
     * alternate unit factor, opening stock) depend on the unit, so SaveItem checks them.
     */
    public static function rulesFor(Business $business, ?Item $ignore = null): array
    {
        $inShop = fn (string $table) => Rule::exists($table, 'id')->where('business_id', $business->id);

        return [
            'name' => ['required', 'string', 'max:160'],
            'category_id' => ['nullable', 'integer', $inShop('categories')],
            'sku' => ['nullable', 'string', 'max:40', 'alpha_dash',
                Rule::unique('items', 'sku')->where('business_id', $business->id)->ignore($ignore)],
            'barcode' => ['nullable', 'string', 'max:64',
                Rule::unique('items', 'barcode')->where('business_id', $business->id)->ignore($ignore)],
            'hsn_code' => ['nullable', 'regex:/^(\d{4}|\d{6}|\d{8})$/'],
            'gst_rate_bp' => ['required', 'integer', Rule::in(config('gst.rates_bp'))],
            'unit_id' => ['required', 'integer', $inShop('units')],
            'alt_unit_id' => ['nullable', 'integer', 'different:unit_id', $inShop('units')],
            'alt_unit_factor' => ['required_with:alt_unit_id', 'nullable', 'string', 'max:20'],
            'mrp' => ['nullable', new MoneyRule],
            'sale_price' => ['nullable', new MoneyRule],
            'trade_price' => ['nullable', new MoneyRule],
            'cost_price' => ['nullable', new MoneyRule],
            'reorder_level' => ['nullable', 'string', 'max:20'],
            'opening_stock' => ['nullable', 'string', 'max:20'],
            'serials' => ['nullable', 'array', 'max:1000'],
            'track_serials' => ['nullable', 'boolean'],
            'warranty_months' => ['nullable', 'integer', 'min:0', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'hsn_code.regex' => __('An HSN code has 4, 6 or 8 digits.'),
            'gst_rate_bp.in' => __('Pick one of the GST rates in the list.'),
            'sku.unique' => __('This SKU is already used, possibly by a deleted item. Restore that item or pick another SKU.'),
            'barcode.unique' => __('This barcode is already used, possibly by a deleted item. Restore that item or check the barcode.'),
        ];
    }
}
