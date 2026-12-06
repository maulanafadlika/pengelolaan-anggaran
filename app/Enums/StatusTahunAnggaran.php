<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusTahunAnggaran: string implements HasColor, HasLabel
{
    case Penyusunan = 'penyusunan';
    case Diajukan = 'diajukan';
    case Aktif = 'aktif';
    case Selesai = 'selesai';

    public function getLabel(): string
    {
        return match ($this) {
            self::Penyusunan => 'Penyusunan',
            self::Diajukan => 'Diajukan',
            self::Aktif => 'Aktif',
            self::Selesai => 'Selesai',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Penyusunan => 'gray',
            self::Diajukan => 'info',
            self::Aktif => 'success',
            self::Selesai => 'gray',
        };
    }
}
