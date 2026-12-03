<?php

namespace App\Filament\Widgets;

use App\Enums\JenisKas;
use App\Filament\Widgets\Concerns\HanyaCfoCeo;
use App\Models\TransaksiKas;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ArusKasChart extends ChartWidget
{
    use HanyaCfoCeo;

    protected ?string $heading = 'Arus Kas 6 Bulan Terakhir';

    protected static ?int $sort = 3;

    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        abort_unless(static::canView(), 403);

        $bulan = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));

        $ekspresiBulan = DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', tanggal)"
            : "DATE_FORMAT(tanggal, '%Y-%m')";

        // Satu query agregat untuk seluruh rentang.
        $total = TransaksiKas::query()
            ->where('tanggal', '>=', $bulan->first()->toDateString())
            ->groupBy('periode', 'jenis')
            ->selectRaw("{$ekspresiBulan} as periode, jenis, SUM(nominal) as total")
            ->get()
            ->mapWithKeys(fn ($r) => [$r->periode.'|'.$r->jenis->value => (int) $r->total]);

        $seri = fn (JenisKas $jenis) => $bulan
            ->map(fn ($b) => $total[$b->format('Y-m').'|'.$jenis->value] ?? 0)->all();

        return [
            'labels' => $bulan->map(fn ($b) => $b->translatedFormat('M Y'))->all(),
            'datasets' => [
                ['label' => 'Kas Masuk', 'data' => $seri(JenisKas::Masuk), 'borderColor' => '#77a160',
                    'backgroundColor' => 'rgba(119,161,96,0.15)', 'fill' => true, 'tension' => 0.35],
                ['label' => 'Kas Keluar', 'data' => $seri(JenisKas::Keluar), 'borderColor' => '#063104',
                    'backgroundColor' => 'transparent', 'tension' => 0.35],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return $this->opsiRupiah();
    }
}
