<?php

namespace App\Support;

class ListingPeriod
{
    public const TIMEZONE = 'Asia/Jakarta';

    public const OPTIONS = [
        'today' => ['label' => 'Hari ini', 'days' => 1],
        'last_7' => ['label' => '7 hari terakhir', 'days' => 7],
        'last_30' => ['label' => '30 hari terakhir', 'days' => 30],
    ];

    public static function selected(mixed $value): ?string
    {
        return is_string($value) && isset(self::OPTIONS[$value]) ? $value : null;
    }

    public static function bounds(string $period): array
    {
        $today = now(self::TIMEZONE)->startOfDay();
        $days = self::OPTIONS[$period]['days'];
        $appTimezone = config('app.timezone');

        $start = $today->copy()->subDays($days - 1);
        $end = $today->copy()->addDay();

        return [
            $start->setTimezone($appTimezone),
            $end->setTimezone($appTimezone),
        ];
    }
}
