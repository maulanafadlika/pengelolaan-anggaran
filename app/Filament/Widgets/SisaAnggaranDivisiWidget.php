<?php

namespace App\Filament\Widgets;

use App\Enums\Peran;
use App\Enums\StatusTahunAnggaran;
use App\Models\PosAnggaran;
use App\Services\Rupiah;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SisaAnggaranDivisiWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    // Matikan polling 5 detik bawaan (CanPoll): tidak ada kebutuhan refresh
    // otomatis, dan polling terus-menerus di dashboard berisiko mengganggu
    // komponen Alpine lain di halaman (mis. dropdown menu profil).
    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return auth()->user()->hasRole(Peran::KepalaDivisi->value);
    }

    protected function getStats(): array
    {
        $pengguna = auth()->user();

        // Satu query agregat, tanpa N+1.
        $agregat = PosAnggaran::query()
            ->whereHas('anggaranDivisi', function ($query) use ($pengguna) {
                $query->where('divisi_id', $pengguna->divisi_id)
                    ->whereHas('tahunAnggaran', fn ($q) => $q->where('status', StatusTahunAnggaran::Aktif));
            })
            ->selectRaw('COALESCE(SUM(nominal), 0) as total_anggaran, COALESCE(SUM(realisasi), 0) as total_realisasi')
            ->first();

        $totalAnggaran = (int) $agregat->total_anggaran;
        $totalRealisasi = (int) $agregat->total_realisasi;
        $sisa = $totalAnggaran - $totalRealisasi;
        $persenSerapan = $totalAnggaran > 0 ? ($totalRealisasi / $totalAnggaran) : 0;

        return [
            Stat::make('Anggaran Divisi (Tahun Aktif)', Rupiah::format($totalAnggaran)),
            Stat::make('Realisasi', Rupiah::format($totalRealisasi)),
            Stat::make('Sisa Anggaran', Rupiah::format($sisa))
                ->color($persenSerapan >= 0.9 ? 'warning' : 'success'),
        ];
    }
}
