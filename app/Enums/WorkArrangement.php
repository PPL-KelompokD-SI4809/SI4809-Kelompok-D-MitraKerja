<?php

namespace App\Enums;

enum WorkArrangement: string
{
    case ON_SITE = 'On-site';
    case HYBRID = 'Hybrid';
    case REMOTE = 'Remote';
    case SHIFT = 'Shift';

    /**
     * Get all valid work arrangement values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
