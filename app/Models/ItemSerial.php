<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** One serial / IMEI number of a serial-tracked item. Status: in_stock, sold, written_off. */
class ItemSerial extends Model
{
    use BelongsToBusiness;

    public const STATUSES = ['in_stock', 'sold', 'written_off'];

    protected $fillable = ['business_id', 'item_id', 'serial', 'status', 'stock_movement_id'];

    public function statusLabel(): string
    {
        return match ($this->status) {
            'in_stock' => __('In stock'),
            'sold' => __('Sold'),
            'written_off' => __('Written off'),
        };
    }
}
