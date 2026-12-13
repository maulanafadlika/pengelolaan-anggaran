<?php

namespace App\Filament\Exports;

use App\Models\PosAnggaran;
use App\Services\Rupiah;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

class PosAnggaranExporter extends Exporter
{
    protected static ?string $model = PosAnggaran::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('anggaranDivisi.divisi.nama')
                ->label('Divisi'),
            ExportColumn::make('anggaranDivisi.tahunAnggaran.tahun')
                ->label('Tahun'),
            ExportColumn::make('kategoriPos.nama')
                ->label('Kategori Pos'),
            ExportColumn::make('uraian')
                ->label('Uraian'),
            ExportColumn::make('nominal')
                ->label('Anggaran')
                ->formatStateUsing(fn ($state) => Rupiah::format($state)),
            ExportColumn::make('realisasi')
                ->label('Realisasi')
                ->formatStateUsing(fn ($state) => Rupiah::format($state)),
            ExportColumn::make('sisa')
                ->label('Sisa')
                ->state(fn (PosAnggaran $record) => $record->nominal - $record->realisasi)
                ->formatStateUsing(fn ($state) => Rupiah::format($state)),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Ekspor laporan realisasi selesai, '.Number::format($export->successful_rows).' baris berhasil diekspor.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' baris gagal.';
        }

        return $body;
    }
}
