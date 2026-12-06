<?php

namespace App\Filament\Resources\TahunAnggarans\Tables;

use App\Actions\Anggaran\AjukanKeCeo;
use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Anggaran\KembalikanAnggaran;
use App\Actions\Anggaran\TetapkanAnggaran;
use App\Actions\Anggaran\TutupTahun;
use App\Models\TahunAnggaran;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class TahunAnggaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('anggaranDivisi')->with('ditetapkanOleh'))
            ->columns([
                TextColumn::make('tahun')
                    ->label('Tahun')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('anggaran_divisi_count')
                    ->label('Jumlah Divisi'),
                TextColumn::make('ditetapkanOleh.name')
                    ->label('Ditetapkan Oleh')
                    ->placeholder('-'),
                TextColumn::make('ditetapkan_at')
                    ->label('Ditetapkan Pada')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
            ])
            ->defaultSort('tahun', 'desc')
            ->headerActions([
                static::bukaPeriodeAction(),
            ])
            ->recordActions([
                static::ajukanKeCeoAction(),
                static::tetapkanAction(),
                static::kembalikanAction(),
                static::tutupTahunAction(),
            ]);
    }

    protected static function bukaPeriodeAction(): Action
    {
        return Action::make('bukaPeriode')
            ->label('Buka Periode')
            ->visible(fn () => auth()->user()->can('create', TahunAnggaran::class))
            ->schema([
                TextInput::make('tahun')
                    ->label('Tahun')
                    ->numeric()
                    ->required()
                    ->minValue(2000)
                    ->maxValue(2100),
            ])
            ->requiresConfirmation()
            ->action(function (array $data) {
                static::jalankan(fn () => (new BukaPeriode)->handle(auth()->user(), (int) $data['tahun']), 'Periode anggaran dibuka');
            });
    }

    protected static function ajukanKeCeoAction(): Action
    {
        return Action::make('ajukanKeCeo')
            ->label('Ajukan ke CEO')
            ->color('info')
            ->requiresConfirmation()
            ->visible(fn (TahunAnggaran $record) => auth()->user()->can('ajukanKeCeo', $record))
            ->action(function (TahunAnggaran $record) {
                static::jalankan(fn () => (new AjukanKeCeo)->handle(auth()->user(), $record), 'Anggaran diajukan ke CEO');
            });
    }

    protected static function tetapkanAction(): Action
    {
        return Action::make('tetapkan')
            ->label('Tetapkan')
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (TahunAnggaran $record) => auth()->user()->can('tetapkan', $record))
            ->action(function (TahunAnggaran $record) {
                static::jalankan(fn () => (new TetapkanAnggaran)->handle(auth()->user(), $record), 'Anggaran ditetapkan');
            });
    }

    protected static function kembalikanAction(): Action
    {
        return Action::make('kembalikan')
            ->label('Kembalikan')
            ->color('danger')
            ->visible(fn (TahunAnggaran $record) => auth()->user()->can('kembalikan', $record))
            ->schema([
                Textarea::make('catatan')
                    ->label('Catatan')
                    ->required(),
            ])
            ->requiresConfirmation()
            ->action(function (array $data, TahunAnggaran $record) {
                static::jalankan(fn () => (new KembalikanAnggaran)->handle(auth()->user(), $record, $data['catatan']), 'Anggaran dikembalikan ke CFO');
            });
    }

    protected static function tutupTahunAction(): Action
    {
        return Action::make('tutupTahun')
            ->label('Tutup Tahun')
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription('Tahun anggaran ini akan diarsipkan sebagai Selesai. Pos anggarannya tidak bisa lagi dipakai untuk pengajuan atau kas keluar baru, tapi datanya tetap tersimpan untuk laporan.')
            ->visible(fn (TahunAnggaran $record) => auth()->user()->can('tutup', $record))
            ->action(function (TahunAnggaran $record) {
                static::jalankan(fn () => (new TutupTahun)->handle(auth()->user(), $record), 'Tahun anggaran ditutup');
            });
    }

    protected static function jalankan(\Closure $callback, string $pesanSukses): void
    {
        try {
            $callback();
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        } catch (AuthorizationException) {
            Notification::make()->danger()->title('Data sudah diproses pengguna lain, silakan muat ulang halaman.')->send();

            return;
        }

        Notification::make()->success()->title($pesanSukses)->send();
    }
}
