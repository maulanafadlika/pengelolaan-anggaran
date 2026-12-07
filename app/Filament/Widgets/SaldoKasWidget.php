<?php

namespace App\Filament\Widgets;

use App\Enums\JenisKas;
use App\Enums\Peran;
use App\Models\TransaksiKas;
use App\Services\Rupiah;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SaldoKasWidget extends StatsOverviewWidget
{
    // Eksplisit (bukan default -1): supaya tidak seri dengan SambutanWidget
    // (sort -1) dan selalu tampil di bawah kartu sambutan, konsisten di semua peran.
    protected static ?int $sort = 0;

    // Matikan polling 5 detik bawaan (CanPoll): tidak ada kebutuhan refresh
    // otomatis, dan polling terus-menerus di dashboard berisiko mengganggu
    // komponen Alpine lain di halaman (mis. dropdown menu profil).
    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return auth()->user()->hasRole([Peran::Cfo->value, Peran::Ceo->value]);
    }

    protected function getStats(): array
    {
        $totalMasuk = TransaksiKas::where('jenis', JenisKas::Masuk->value)->sum('nominal');
        $totalKeluar = TransaksiKas::where('jenis', JenisKas::Keluar->value)->sum('nominal');

        return [
            Stat::make('Saldo Kas', Rupiah::format($totalMasuk - $totalKeluar)),
            Stat::make('Total Kas Masuk', Rupiah::format($totalMasuk)),
            Stat::make('Total Kas Keluar', Rupiah::format($totalKeluar)),
        ];
    }
}
