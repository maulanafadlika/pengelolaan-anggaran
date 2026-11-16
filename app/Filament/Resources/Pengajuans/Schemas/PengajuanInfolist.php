<?php

namespace App\Filament\Resources\Pengajuans\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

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
                                    ->url(fn ($record) => route('bukti-nota.unduh', $record))
                                    ->openUrlInNewTab(),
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
