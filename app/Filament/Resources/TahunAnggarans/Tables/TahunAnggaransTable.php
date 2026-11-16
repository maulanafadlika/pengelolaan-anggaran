<?php

namespace App\Filament\Resources\TahunAnggarans\Tables;

use App\Actions\Anggaran\AjukanKeCeo;
use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Anggaran\KembalikanAnggaran;
use App\Actions\Anggaran\TetapkanAnggaran;
use App\Models\TahunAnggaran;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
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
                try {
                    (new BukaPeriode)->handle(auth()->user(), (int) $data['tahun']);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Periode anggaran dibuka')->send();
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
                try {
                    (new AjukanKeCeo)->handle(auth()->user(), $record);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Anggaran diajukan ke CEO')->send();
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
                try {
                    (new TetapkanAnggaran)->handle(auth()->user(), $record);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Anggaran ditetapkan')->send();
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
                try {
                    (new KembalikanAnggaran)->handle(auth()->user(), $record, $data['catatan']);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Anggaran dikembalikan ke CFO')->send();
            });
    }
}
