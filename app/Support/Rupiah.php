<?php

namespace App\Support;

class Rupiah
{
    public static function format(int|float|null $n): string
    {
        return 'Rp'.number_format((int) $n, 0, ',', '.');
    }
}
