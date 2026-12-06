<?php

namespace App\Filament\Resources\TransaksiKas\Tables;

use App\Actions\Kas\BuatTransaksiPembalik;
use App\Enums\JenisKas;
use App\Models\TransaksiKas;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class TransaksiKasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['posAnggaran', 'dicatatOleh', 'pembalikDari']))
            ->columns([
                TextColumn::make('nomor')
                    ->label('Nomor')
                    ->searchable(),
                TextColumn::make('jenis')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('posAnggaran.uraian')
                    ->label('Pos Anggaran')
                    ->placeholder('-'),
                TextColumn::make('nominal')
                    ->label('Nominal')
                    ->money('IDR', decimalPlaces: 0, locale: 'id'),
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d M Y'),
                TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->limit(40),
                TextColumn::make('dicatatOleh.name')
                    ->label('Dicatat Oleh'),
                TextColumn::make('pembalikDari.nomor')
                    ->label('Koreksi Dari')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('jenis')
                    ->label('Jenis')
                    ->options([
                        JenisKas::Masuk->value => 'Masuk',
                        JenisKas::Keluar->value => 'Keluar',
                    ]),
            ])
            ->recordActions([
                static::pembalikAction(),
            ])
            ->defaultSort('id', 'desc');
    }

    protected static function pembalikAction(): Action
    {
        return Action::make('pembalik')
            ->label('Buat Transaksi Pembalik')
            ->color('warning')
            ->schema([
                Textarea::make('alasan')
                    ->label('Alasan Koreksi')
                    ->required(),
            ])
            ->requiresConfirmation()
            ->visible(fn (TransaksiKas $record) => auth()->user()->can('pembalik', $record))
            ->action(function (array $data, TransaksiKas $record) {
                try {
                    (new BuatTransaksiPembalik)->handle(auth()->user(), $record, $data['alasan']);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                } catch (AuthorizationException) {
                    Notification::make()->danger()->title('Data sudah diproses pengguna lain, silakan muat ulang halaman.')->send();

                    return;
                }

                Notification::make()->success()->title('Transaksi pembalik dibuat')->send();
            });
    }
}
