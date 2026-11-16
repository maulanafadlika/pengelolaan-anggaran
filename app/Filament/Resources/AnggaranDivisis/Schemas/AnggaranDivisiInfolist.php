<?php

namespace App\Filament\Resources\AnggaranDivisis\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AnggaranDivisiInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('RAB Divisi')
                    ->schema([
                        TextEntry::make('tahunAnggaran.tahun')
                            ->label('Tahun Anggaran'),
                        TextEntry::make('divisi.nama')
                            ->label('Divisi'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge(),
                    ])
                    ->columns(3),
                Section::make('Pos Anggaran')
                    ->schema([
                        RepeatableEntry::make('posAnggaran')
                            ->label('')
                            ->schema([
                                TextEntry::make('kategoriPos.nama')
                                    ->label('Kategori Pos'),
                                TextEntry::make('uraian')
                                    ->label('Uraian'),
                                TextEntry::make('nominal')
                                    ->label('Nominal')
                                    ->money('IDR', decimalPlaces: 0, locale: 'id'),
                            ])
                            ->columns(3),
                        TextEntry::make('total_rab')
                            ->label('Total RAB')
                            ->state(fn ($record) => $record->posAnggaran->sum('nominal'))
                            ->money('IDR', decimalPlaces: 0, locale: 'id'),
                    ]),
                Section::make('Riwayat Revisi')
                    ->schema([
                        RepeatableEntry::make('catatanRevisi')
                            ->label('')
                            ->schema([
                                TextEntry::make('user.name')
                                    ->label('Oleh'),
                                TextEntry::make('catatan')
                                    ->label('Catatan'),
                                TextEntry::make('created_at')
                                    ->label('Waktu')
                                    ->dateTime('d M Y H:i'),
                            ])
                            ->columns(3),
                    ])
                    ->visible(fn ($record) => $record->catatanRevisi->isNotEmpty()),
            ]);
    }
}
