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

    /**
     * Sumbu Y berformat Rupiah, tanpa garis vertikal.
     *
     * Harus me-return satu RawJs utuh, bukan array PHP yang di dalamnya memuat
     * RawJs bersarang: Illuminate\Support\Js::from() (dipakai blade @js() chart
     * Filament) hanya mengecek instance Js di level paling luar, tidak
     * merekursif ke dalam array — RawJs yang ditaruh di tengah array akan
     * ikut ter-json_encode apa adanya (jadi objek kosong `{}`, bukan raw JS),
     * sehingga Chart.js gagal menjalankan callback dan chart macet di "Memuat...".
     */
    protected function opsiRupiah(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                plugins: { legend: { position: 'bottom' } },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (v) => 'Rp ' + Number(v).toLocaleString('id-ID'),
                        },
                    },
                },
            }
        JS);
    }
}
