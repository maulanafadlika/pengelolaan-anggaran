<?php

namespace App\Filament\Resources\Pengajuans\Schemas;

use App\Enums\Peran;
use App\Models\Pengajuan;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;

class PengajuanInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pengajuan')
                    ->schema([
                        TextEntry::make('nomor')
                            ->label('Nomor'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge(),
                        TextEntry::make('user.name')
                            ->label('Pengaju'),
                        TextEntry::make('divisi.nama')
                            ->label('Divisi'),
                        TextEntry::make('jenis')
                            ->label('Jenis'),
                        TextEntry::make('posAnggaran.uraian')
                            ->label('Pos Anggaran'),
                        TextEntry::make('nominal')
                            ->label('Nominal')
                            ->money('IDR', decimalPlaces: 0, locale: 'id'),
                        TextEntry::make('sisa_pos')
                            ->label('Sisa Pos')
                            ->state(fn (Pengajuan $record) => $record->posAnggaran->sisa())
                            ->money('IDR', decimalPlaces: 0, locale: 'id')
                            ->visible(fn () => auth()->user()->hasRole([Peran::Cfo->value, Peran::Ceo->value])),
                        TextEntry::make('tanggal_transaksi')
                            ->label('Tanggal Transaksi')
                            ->date('d M Y'),
                        TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->columnSpanFull(),
                    ])
                    ->columns(3),
                Section::make('Bukti Nota')
                    ->schema([
                        RepeatableEntry::make('buktiNota')
                            ->label('')
                            ->schema([
                                TextEntry::make('nama_asli')
                                    ->label('Nama File')
                                    ->url(fn ($record) => $record->mime === 'application/pdf'
                                        ? route('bukti-nota.lihat', $record)
                                        : null)
                                    ->openUrlInNewTab()
                                    ->action(
                                        Action::make('lihatGambar')
                                            ->label('Lihat Nota')
                                            ->modalHeading(fn ($record) => $record->nama_asli)
                                            ->modalContent(fn ($record) => view('filament.infolists.pratinjau-gambar-bukti-nota', [
                                                'url' => route('bukti-nota.lihat', $record),
                                            ]))
                                            ->modalSubmitAction(false)
                                            ->modalCancelAction(false)
                                            ->modalWidth(Width::Large)
                                    ),
                            ]),
                    ])
                    ->visible(fn ($record) => $record->buktiNota->isNotEmpty()),
                Section::make('Riwayat Persetujuan')
                    ->schema([
                        RepeatableEntry::make('persetujuan')
                            ->label('')
                            ->schema([
                                TextEntry::make('user.name')
                                    ->label('Oleh'),
                                TextEntry::make('tahap')
                                    ->label('Tahap'),
                                TextEntry::make('keputusan')
                                    ->label('Keputusan')
                                    ->badge(),
                                TextEntry::make('alasan')
                                    ->label('Alasan')
                                    ->placeholder('-'),
                                TextEntry::make('created_at')
                                    ->label('Waktu')
                                    ->dateTime('d M Y H:i'),
                            ])
                            ->columns(5),
                    ])
                    ->visible(fn ($record) => $record->persetujuan->isNotEmpty()),
            ]);
    }
}
