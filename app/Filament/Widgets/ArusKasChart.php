<?php

namespace App\Filament\Widgets;

use App\Enums\JenisKas;
use App\Filament\Widgets\Concerns\HanyaCfoCeo;
use App\Models\TransaksiKas;
use Filament\Support\Colors\Color;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ArusKasChart extends ChartWidget
{
    use HanyaCfoCeo;

    // Matikan polling 5 detik bawaan (CanPoll): tidak ada kebutuhan refresh
    // otomatis, dan polling terus-menerus di dashboard berisiko mengganggu
    // komponen Alpine lain di halaman (mis. dropdown menu profil).
    protected ?string $pollingInterval = null;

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

        // Warna disamakan dengan badge jenis kas (JenisKas::getColor(): Masuk=success, Keluar=danger).
        $hijau = Color::Green[500];
        $merah = Color::Red[500];

        return [
            'labels' => $bulan->map(fn ($b) => $b->translatedFormat('M Y'))->all(),
            'datasets' => [
                ['label' => 'Kas Masuk', 'data' => $seri(JenisKas::Masuk), 'borderColor' => $hijau,
                    'backgroundColor' => str_replace(')', ' / 15%)', $hijau), 'fill' => true, 'tension' => 0.35],
                ['label' => 'Kas Keluar', 'data' => $seri(JenisKas::Keluar), 'borderColor' => $merah,
                    'backgroundColor' => 'transparent', 'tension' => 0.35],
            ],
        ];
    }

    protected function getOptions(): RawJs
    {
        return $this->opsiRupiah();
    }
}
