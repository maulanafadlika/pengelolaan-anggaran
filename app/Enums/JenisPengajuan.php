<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum JenisPengajuan: string implements HasLabel
{
    case Reimburse = 'reimburse';
    case PermintaanDana = 'permintaan_dana';

    public function getLabel(): string
    {
        return match ($this) {
            self::Reimburse => 'Reimburse',
            self::PermintaanDana => 'Permintaan Dana',
        };
    }
}
