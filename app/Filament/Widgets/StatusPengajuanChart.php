<?php

namespace App\Filament\Widgets;

use App\Enums\StatusPengajuan;
use App\Models\Pengajuan;
use Filament\Widgets\ChartWidget;

class StatusPengajuanChart extends ChartWidget
{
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

        $warna = [
            StatusPengajuan::MenungguKadiv->value => '#d9b44a',
            StatusPengajuan::MenungguCfo->value => '#6b8fa3',
            StatusPengajuan::Dicairkan->value => '#063104',
            StatusPengajuan::Ditolak->value => '#b5533c',
            StatusPengajuan::Dibatalkan->value => '#b9b9ac',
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
