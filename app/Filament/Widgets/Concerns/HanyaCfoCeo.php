<?php

namespace App\Filament\Widgets\Concerns;

use App\Enums\Peran;
use Filament\Support\RawJs;

trait HanyaCfoCeo
{
    public static function canView(): bool
    {
        return auth()->user()->hasRole([Peran::Cfo->value, Peran::Ceo->value]);
    }

    /** Sumbu Y berformat Rupiah, tanpa garis vertikal. */
    protected function opsiRupiah(): array
    {
        return [
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => [
                'x' => ['grid' => ['display' => false]],
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['callback' => RawJs::make("(v) => 'Rp ' + Number(v).toLocaleString('id-ID')")],
                ],
            ],
        ];
    }
}
