<?php

namespace App\Services;

class Rupiah
{
    public static function format(int $nominal): string
    {
        return 'Rp '.number_format($nominal, 0, ',', '.');
    }
}
