<?php

namespace App\Filament\Resources\AnggaranDivisis\Pages;

use App\Actions\Anggaran\KirimRab;
use App\Filament\Resources\AnggaranDivisis\AnggaranDivisiResource;
use App\Models\AnggaranDivisi;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class EditAnggaranDivisi extends EditRecord
{
    protected static string $resource = AnggaranDivisiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kirim')
                ->label('Kirim RAB')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (AnggaranDivisi $record) => auth()->user()->can('kirim', $record))
                ->action(function (AnggaranDivisi $record) {
                    try {
                        (new KirimRab)->handle(auth()->user(), $record);
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();

                        return;
                    } catch (AuthorizationException) {
                        Notification::make()->danger()->title('Data sudah diproses pengguna lain, silakan muat ulang halaman.')->send();

                        return;
                    }

                    Notification::make()->success()->title('RAB dikirim ke CFO')->send();

                    $this->redirect(static::getResource()::getUrl('index'));
                }),
        ];
    }
}
