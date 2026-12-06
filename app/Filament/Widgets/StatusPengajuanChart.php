<?php

namespace App\Filament\Widgets;

use App\Enums\StatusPengajuan;
use App\Models\Pengajuan;
use Filament\Support\Colors\Color;
use Filament\Widgets\ChartWidget;

class StatusPengajuanChart extends ChartWidget
{
    // Matikan polling 5 detik bawaan (CanPoll): tidak ada kebutuhan refresh
    // otomatis, dan polling terus-menerus di dashboard berisiko mengganggu
    // komponen Alpine lain di halaman (mis. dropdown menu profil).
    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Status Pengajuan';

    protected static ?int $sort = 4;

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        return auth()->user()->can('viewAny', Pengajuan::class);
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        // Dibatasi sesuai peran (scope divisi/milik sendiri), satu query agregat.
        $jumlah = Pengajuan::query()
            ->untukPengguna(auth()->user())
            ->groupBy('status')
            ->selectRaw('status, COUNT(*) as total')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->status->value => (int) $r->total]);

        // Warna disamakan persis dengan badge status (StatusPengajuan::getColor()) agar konsisten
        // di seluruh aplikasi dan tetap terbaca di tema terang maupun gelap.
        $warna = [
            StatusPengajuan::MenungguKadiv->value => Color::Amber[500],
            StatusPengajuan::MenungguCfo->value => '#5B9BFF',
            StatusPengajuan::Dicairkan->value => Color::Green[500],
            StatusPengajuan::Ditolak->value => Color::Red[500],
            StatusPengajuan::Dibatalkan->value => Color::Zinc[500],
        ];

        $status = StatusPengajuan::cases();

        return [
            'labels' => array_map(fn ($s) => $s->getLabel(), $status),
            'datasets' => [[
                'data' => array_map(fn ($s) => $jumlah[$s->value] ?? 0, $status),
                'backgroundColor' => array_map(fn ($s) => $warna[$s->value], $status),
                'borderWidth' => 0,
            ]],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['position' => 'bottom']],
            'cutout' => '68%',
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }
}
