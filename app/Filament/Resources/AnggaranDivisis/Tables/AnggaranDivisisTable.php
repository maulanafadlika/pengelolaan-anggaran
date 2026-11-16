<?php

namespace App\Filament\Resources\AnggaranDivisis\Tables;

use App\Actions\Anggaran\KembalikanRab;
use App\Actions\Anggaran\SetujuiRab;
use App\Enums\StatusRab;
use App\Models\AnggaranDivisi;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class AnggaranDivisisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['tahunAnggaran', 'divisi'])->withSum('posAnggaran', 'nominal'))
            ->columns([
                TextColumn::make('tahunAnggaran.tahun')
                    ->label('Tahun'),
                TextColumn::make('divisi.nama')
                    ->label('Divisi'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('pos_anggaran_sum_nominal')
                    ->label('Total RAB')
                    ->money('IDR', decimalPlaces: 0, locale: 'id'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(fn () => collect(StatusRab::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()])),
            ])
            ->recordActions([
                ViewAction::make(),
                static::setujuiAction(),
                static::kembalikanAction(),
            ])
            ->defaultSort('id', 'desc');
    }

    protected static function setujuiAction(): Action
    {
        return Action::make('setujui')
            ->label('Setujui')
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (AnggaranDivisi $record) => auth()->user()->can('setujui', $record))
            ->action(function (AnggaranDivisi $record) {
                try {
                    (new SetujuiRab)->handle(auth()->user(), $record);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('RAB disetujui')->send();
            });
    }

    protected static function kembalikanAction(): Action
    {
        return Action::make('kembalikan')
            ->label('Kembalikan')
            ->color('danger')
            ->schema([
                Textarea::make('catatan')
                    ->label('Catatan')
                    ->required(),
            ])
            ->requiresConfirmation()
            ->visible(fn (AnggaranDivisi $record) => auth()->user()->can('kembalikan', $record))
            ->action(function (array $data, AnggaranDivisi $record) {
                try {
                    (new KembalikanRab)->handle(auth()->user(), $record, $data['catatan']);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('RAB dikembalikan')->send();
            });
    }
}
