<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusPengajuan: string implements HasColor, HasLabel
{
    case MenungguKadiv = 'menunggu_kadiv';
    case MenungguCfo = 'menunggu_cfo';
    case Dicairkan = 'dicairkan';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    public function getLabel(): string
    {
        return match ($this) {
            self::MenungguKadiv => 'Menunggu Kadiv',
            self::MenungguCfo => 'Menunggu CFO',
            self::Dicairkan => 'Dicairkan',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::MenungguKadiv => 'warning',
            self::MenungguCfo => 'info',
            self::Dicairkan => 'success',
            self::Ditolak => 'danger',
            self::Dibatalkan => 'gray',
        };
    }
}
