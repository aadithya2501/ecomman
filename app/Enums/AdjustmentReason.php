<?php

namespace App\Enums;

enum AdjustmentReason: string
{
    case Damaged = 'damaged';
    case Lost = 'lost';
    case CountCorrection = 'count_correction';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Damaged => __('Damaged'),
            self::Lost => __('Lost'),
            self::CountCorrection => __('Count correction'),
            self::Other => __('Other'),
        };
    }
}
