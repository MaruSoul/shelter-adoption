<?php

namespace App\Support;

/** Великі числа для відвідувачів: «14 565» українською, «14,565» англійською. */
class NumberFormat
{
    public static function grouped(int $n, ?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'en'
            ? number_format($n)
            : number_format($n, 0, ',', "\u{00A0}");
    }
}
