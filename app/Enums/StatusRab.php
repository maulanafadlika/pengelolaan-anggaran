<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusRab: string implements HasColor, HasLabel
{
    case Draf = 'draf';
    case Dikirim = 'dikirim';
    case Dikembalikan = 'dikembalikan';
    case Disetujui = 'disetujui';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Dikirim => 'Dikirim',
            self::Dikembalikan => 'Dikembalikan',
            self::Disetujui => 'Disetujui',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draf => 'gray',
            self::Dikirim => 'info',
            self::Dikembalikan => 'warning',
            self::Disetujui => 'success',
        };
    }
}
