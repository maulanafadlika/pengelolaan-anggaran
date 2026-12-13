<?php

namespace App\Filament\Pages;

use App\Enums\JenisKas;
use App\Enums\Peran;
use App\Filament\Exports\PosAnggaranExporter;
use App\Models\Divisi;
use App\Models\PosAnggaran;
use App\Models\TahunAnggaran;
use App\Models\TransaksiKas;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LaporanKeuangan extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.laporan-keuangan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?string $title = 'Laporan Keuangan';

    public static function canAccess(): bool
    {
        /** @var User $pengguna */
        $pengguna = auth()->user();

        return $pengguna->hasRole([Peran::Cfo->value, Peran::Ceo->value]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(PosAnggaran::query()->with(['kategoriPos', 'anggaranDivisi.divisi', 'anggaranDivisi.tahunAnggaran']))
            ->columns([
                TextColumn::make('anggaranDivisi.tahunAnggaran.tahun')->label('Tahun'),
                TextColumn::make('anggaranDivisi.divisi.nama')->label('Divisi'),
                TextColumn::make('kategoriPos.nama')->label('Kategori Pos'),
                TextColumn::make('uraian')->label('Uraian'),
                TextColumn::make('nominal')->label('Anggaran')->money('IDR', decimalPlaces: 0, locale: 'id'),
                TextColumn::make('realisasi')->label('Realisasi')->money('IDR', decimalPlaces: 0, locale: 'id'),
            ])
            ->filters([
                SelectFilter::make('tahun_anggaran')
                    ->label('Tahun Anggaran')
                    ->options(fn () => TahunAnggaran::pluck('tahun', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'],
                        fn ($q) => $q->whereHas('anggaranDivisi', fn ($q2) => $q2->where('tahun_anggaran_id', $data['value']))
                    )),
                SelectFilter::make('divisi')
                    ->label('Divisi')
                    ->options(fn () => Divisi::pluck('nama', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'],
                        fn ($q) => $q->whereHas('anggaranDivisi', fn ($q2) => $q2->where('divisi_id', $data['value']))
                    )),
            ])
            ->headerActions([
                ExportAction::make()->exporter(PosAnggaranExporter::class),
                $this->unduhPdfAction(),
            ]);
    }

    protected function unduhPdfAction(): Action
    {
        return Action::make('unduhPdf')
            ->label('Ekspor PDF')
            ->url(fn () => route('laporan.pdf', [
                'tahun_anggaran_id' => $this->tableFilters['tahun_anggaran']['value'] ?? null,
                'divisi_id' => $this->tableFilters['divisi']['value'] ?? null,
            ]))
            ->openUrlInNewTab();
    }

    /**
     * Kas adalah kas kantor (BRD BR-12), dan laporan arus kas dipatok ke kapan uang
     * masuk/keluar — jadi filter Tahun Anggaran di sini memakai tahun dari kolom
     * `tanggal` transaksi kas, bukan tahun anggaran pos yang dibebankan.
     */
    protected function tahunTerpilih(): ?int
    {
        $tahunAnggaranId = $this->tableFilters['tahun_anggaran']['value'] ?? null;

        return $tahunAnggaranId ? TahunAnggaran::whereKey($tahunAnggaranId)->value('tahun') : null;
    }

    protected function divisiTerpilih(): ?Divisi
    {
        $divisiId = $this->tableFilters['divisi']['value'] ?? null;

        return $divisiId ? Divisi::find($divisiId) : null;
    }

    public function isDivisiTerpilih(): bool
    {
        return $this->divisiTerpilih() !== null;
    }

    public function getLabelTotalKasKeluar(): string
    {
        if ($divisi = $this->divisiTerpilih()) {
            return "Total Kas Keluar Divisi {$divisi->nama}";
        }

        return 'Total Kas Keluar';
    }

    public function getTotalKasMasuk(): int
    {
        // Kas masuk tidak dibagi per divisi (kas kantor, bukan milik divisi) — kalau
        // filter Divisi aktif, nilainya tidak ditampilkan sama sekali (lihat blade view).
        $query = TransaksiKas::where('jenis', JenisKas::Masuk->value);

        if ($tahun = $this->tahunTerpilih()) {
            $query->whereYear('tanggal', $tahun);
        }

        return (int) $query->sum('nominal');
    }

    public function getTotalKasKeluar(): int
    {
        $query = TransaksiKas::where('jenis', JenisKas::Keluar->value);

        if ($tahun = $this->tahunTerpilih()) {
            $query->whereYear('tanggal', $tahun);
        }

        if ($divisi = $this->divisiTerpilih()) {
            $query->whereHas('posAnggaran.anggaranDivisi', fn ($q) => $q->where('divisi_id', $divisi->id));
        }

        return (int) $query->sum('nominal');
    }
}
