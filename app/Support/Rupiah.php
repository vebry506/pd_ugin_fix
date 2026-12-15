<?php

namespace App\Support;

class Rupiah
{
    /**
     * Format an integer rupiah amount as "Rp 1.234.567" (or "-Rp 1.234.567" when negative).
     */
    public static function format(int $amount): string
    {
        $prefix = $amount < 0 ? '-Rp ' : 'Rp ';

        return $prefix.number_format(abs($amount), 0, ',', '.');
    }
}
