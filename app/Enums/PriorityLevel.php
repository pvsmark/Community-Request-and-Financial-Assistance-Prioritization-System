<?php

namespace App\Enums;

/** Priority categories in the capstone paper; no score thresholds are assumed. */
enum PriorityLevel: string
{
    case Low = 'Low';
    case Moderate = 'Moderate';
    case High = 'High';
    case VeryHigh = 'Very High';

    public static function values(): array
    {
        return array_map(static fn (self $level): string => $level->value, self::cases());
    }
}
