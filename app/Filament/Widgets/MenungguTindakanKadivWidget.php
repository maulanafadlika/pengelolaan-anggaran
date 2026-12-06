<?php

namespace App\Filament\Widgets;

use App\Enums\Peran;
use App\Enums\StatusPengajuan;
use App\Filament\Resources\Pengajuans\PengajuanResource;
use App\Models\Pengajuan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MenungguTindakanKadivWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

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

        $jumlah = Pengajuan::query()
            ->where('divisi_id', $pengguna->divisi_id)
            ->where('status', StatusPengajuan::MenungguKadiv)
            ->count();

        return [
            Stat::make('Menunggu Persetujuan Anda', $jumlah)
                ->description($jumlah > 0 ? 'Klik untuk lihat daftarnya' : 'Tidak ada yang menunggu')
                ->color($jumlah > 0 ? 'warning' : 'success')
                ->url($jumlah > 0 ? PengajuanResource::getUrl(parameters: [
                    'filters' => ['status' => ['value' => StatusPengajuan::MenungguKadiv->value]],
                ]) : null),
        ];
    }
}
