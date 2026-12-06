<?php

namespace App\Filament\Widgets;

use App\Enums\Peran;
use App\Enums\StatusPengajuan;
use App\Models\Pengajuan;
use App\Services\Rupiah;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RingkasanPengajuanSayaWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    // Matikan polling 5 detik bawaan (CanPoll): tidak ada kebutuhan refresh
    // otomatis, dan polling terus-menerus di dashboard berisiko mengganggu
    // komponen Alpine lain di halaman (mis. dropdown menu profil).
    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return auth()->user()->hasRole(Peran::Staf->value);
    }

    protected function getStats(): array
    {
        $penggunaId = auth()->id();

        $dicairkan = StatusPengajuan::Dicairkan->value;
        $menungguKadiv = StatusPengajuan::MenungguKadiv->value;
        $menungguCfo = StatusPengajuan::MenungguCfo->value;

        // Satu query agregat, tanpa N+1.
        $agregat = Pengajuan::query()
            ->where('user_id', $penggunaId)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = '{$dicairkan}' THEN nominal ELSE 0 END) as total_dicairkan")
            ->selectRaw("SUM(CASE WHEN status IN ('{$menungguKadiv}', '{$menungguCfo}') THEN 1 ELSE 0 END) as menunggu")
            ->first();

        return [
            Stat::make('Total Pengajuan', (int) $agregat->total),
            Stat::make('Total Dicairkan', Rupiah::format((int) $agregat->total_dicairkan)),
            Stat::make('Menunggu Keputusan', (int) $agregat->menunggu)
                ->color($agregat->menunggu > 0 ? 'warning' : 'success'),
        ];
    }
}
