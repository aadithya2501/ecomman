<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use BelongsToBusiness, HasFactory, SoftDeletes;

    /** stock_qty_milli is deliberately absent: only StockLedger changes stock. */
    protected $fillable = [
        'category_id', 'unit_id', 'alt_unit_id', 'alt_unit_factor_milli', 'name', 'sku', 'barcode',
        'hsn_code', 'gst_rate_bp', 'mrp_paise', 'sale_price_paise', 'trade_price_paise', 'cost_price_paise',
        'reorder_level_milli', 'track_serials', 'warranty_months', 'is_active',
    ];

    protected $attributes = [
        'stock_qty_milli' => 0,
        'track_serials' => false,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'gst_rate_bp' => 'integer',
            'mrp_paise' => 'integer',
            'sale_price_paise' => 'integer',
            'trade_price_paise' => 'integer',
            'cost_price_paise' => 'integer',
            'stock_qty_milli' => 'integer',
            'reorder_level_milli' => 'integer',
            'alt_unit_factor_milli' => 'integer',
            'track_serials' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function altUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'alt_unit_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function serials(): HasMany
    {
        return $this->hasMany(ItemSerial::class);
    }

    public function needsPrice(): bool
    {
        return $this->sale_price_paise === null;
    }

    /** Active items at or below their reorder level, furthest below first. */
    public function scopeLowStock(Builder $query): void
    {
        $query->where('is_active', true)
            ->whereNotNull('reorder_level_milli')
            ->whereColumn('stock_qty_milli', '<=', 'reorder_level_milli')
            ->orderByRaw('stock_qty_milli - reorder_level_milli')
            ->orderBy('name');
    }

    public function isLowStock(): bool
    {
        return $this->reorder_level_milli !== null && $this->stock_qty_milli <= $this->reorder_level_milli;
    }
}
