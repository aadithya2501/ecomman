<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Opening = 'opening';
    case StockIn = 'stock_in';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Opening => __('Opening stock'),
            self::StockIn => __('Stock in'),
            self::Adjustment => __('Adjustment'),
        };
    }
}
