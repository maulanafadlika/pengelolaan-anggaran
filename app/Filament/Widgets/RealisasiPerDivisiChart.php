<?php

namespace App\Filament\Widgets;

use App\Enums\StatusTahunAnggaran;
use App\Filament\Widgets\Concerns\HanyaCfoCeo;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class RealisasiPerDivisiChart extends ChartWidget
{
    use HanyaCfoCeo;

    // Matikan polling 5 detik bawaan (CanPoll): tidak ada kebutuhan refresh
    // otomatis, dan polling terus-menerus di dashboard berisiko mengganggu
    // komponen Alpine lain di halaman (mis. dropdown menu profil).
    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Anggaran vs Realisasi per Divisi';

    protected ?string $description = 'Tahun anggaran Aktif';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        abort_unless(static::canView(), 403);

        // Satu query agregat, tanpa N+1.
        $baris = DB::table('pos_anggaran')
            ->join('anggaran_divisi', 'anggaran_divisi.id', '=', 'pos_anggaran.anggaran_divisi_id')
            ->join('tahun_anggaran', 'tahun_anggaran.id', '=', 'anggaran_divisi.tahun_anggaran_id')
            ->join('divisi', 'divisi.id', '=', 'anggaran_divisi.divisi_id')
            ->where('tahun_anggaran.status', StatusTahunAnggaran::Aktif->value)
            ->groupBy('divisi.id', 'divisi.nama')
            ->orderBy('divisi.nama')
            ->selectRaw('divisi.nama, SUM(pos_anggaran.nominal) as anggaran, SUM(pos_anggaran.realisasi) as realisasi')
            ->get();

        return [
            'labels' => $baris->pluck('nama')->all(),
            'datasets' => [
                ['label' => 'Anggaran', 'data' => $baris->pluck('anggaran')->map(fn ($v) => (int) $v)->all(),
                    'backgroundColor' => '#5B9BFF', 'borderRadius' => 6],
                ['label' => 'Realisasi', 'data' => $baris->pluck('realisasi')->map(fn ($v) => (int) $v)->all(),
                    'backgroundColor' => '#FFC550', 'borderRadius' => 6],
            ],
        ];
    }

    protected function getOptions(): RawJs
    {
        return $this->opsiRupiah();
    }
}
