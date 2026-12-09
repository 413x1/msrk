<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Indonesian formats from UI_UX_GUIDELINES: "9 Des 2026", "13:19 WIB", "Rp150.000".
 */
class Format
{
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function rupiah(?int $amount): string
    {
        return $amount === null ? '-' : 'Rp'.number_format($amount, 0, ',', '.');
    }

    public static function date(?CarbonInterface $date): string
    {
        if ($date === null) {
            return '-';
        }
        $d = $date->setTimezone(config('app.timezone'));

        return $d->day.' '.self::MONTHS[$d->month - 1].' '.$d->year;
    }

    public static function dateTime(?CarbonInterface $date): string
    {
        if ($date === null) {
            return '-';
        }

        return self::date($date).', '.$date->setTimezone(config('app.timezone'))->format('H:i').' WIB';
    }
}
