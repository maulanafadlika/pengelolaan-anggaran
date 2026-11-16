<?php

namespace App\Filament\Resources\Pengajuans\Tables;

use App\Enums\StatusPengajuan;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PengajuansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'divisi', 'posAnggaran']))
            ->columns([
                TextColumn::make('nomor')
                    ->label('Nomor')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Pengaju')
                    ->searchable(),
                TextColumn::make('divisi.nama')
                    ->label('Divisi'),
                TextColumn::make('jenis')
                    ->label('Jenis'),
                TextColumn::make('nominal')
                    ->label('Nominal')
                    ->money('IDR', decimalPlaces: 0, locale: 'id'),
                TextColumn::make('tanggal_transaksi')
                    ->label('Tanggal')
                    ->date('d M Y'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(fn () => collect(StatusPengajuan::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()])),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }
}
