<?php

namespace App\Enums;

enum EmploymentType: string
{
    case FULL_TIME = 'Penuh waktu';
    case PART_TIME = 'Paruh waktu';
    case CONTRACT = 'Kontrak';
    case INTERNSHIP = 'Magang';
    case FREELANCE = 'Freelance';

    /**
     * Get all valid employment type values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
