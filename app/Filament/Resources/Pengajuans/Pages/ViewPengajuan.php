<?php

namespace App\Filament\Resources\Pengajuans\Pages;

use App\Actions\Pengajuan\BatalkanPengajuan;
use App\Actions\Pengajuan\CairkanPengajuan;
use App\Actions\Pengajuan\SetujuiPengajuan;
use App\Actions\Pengajuan\TolakPengajuan;
use App\Filament\Resources\Pengajuans\PengajuanResource;
use App\Models\Pengajuan;
use App\Services\Rupiah;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class ViewPengajuan extends ViewRecord
{
    protected static string $resource = PengajuanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->setujuiAction(),
            $this->cairkanAction(),
            $this->tolakAction(),
            $this->batalkanAction(),
        ];
    }

    protected function setujuiAction(): Action
    {
        return Action::make('setujui')
            ->label('Setujui')
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (Pengajuan $record) => auth()->user()->can('setujui', $record))
            ->action(function (Pengajuan $record) {
                $this->jalankan(fn () => (new SetujuiPengajuan)->handle(auth()->user(), $record), 'Pengajuan disetujui');
            });
    }

    protected function cairkanAction(): Action
    {
        return Action::make('cairkan')
            ->label('Cairkan')
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (Pengajuan $record) => auth()->user()->can('cairkan', $record))
            ->disabled(fn (Pengajuan $record) => $record->nominal > $record->posAnggaran->sisa())
            ->tooltip(fn (Pengajuan $record) => $record->nominal > $record->posAnggaran->sisa()
                ? 'Melebihi sisa pos anggaran ('.Rupiah::format($record->posAnggaran->sisa()).')'
                : null)
            ->action(function (Pengajuan $record) {
                $this->jalankan(fn () => (new CairkanPengajuan)->handle(auth()->user(), $record), 'Dana dicairkan');
            });
    }

    protected function tolakAction(): Action
    {
        return Action::make('tolak')
            ->label('Tolak')
            ->color('danger')
            ->schema([
                Textarea::make('alasan')->label('Alasan')->required(),
            ])
            ->requiresConfirmation()
            ->visible(fn (Pengajuan $record) => auth()->user()->can('tolak', $record))
            ->action(function (array $data, Pengajuan $record) {
                $this->jalankan(fn () => (new TolakPengajuan)->handle(auth()->user(), $record, $data['alasan']), 'Pengajuan ditolak');
            });
    }

    protected function batalkanAction(): Action
    {
        return Action::make('batalkan')
            ->label('Batalkan')
            ->color('gray')
            ->requiresConfirmation()
            ->visible(fn (Pengajuan $record) => auth()->user()->can('batalkan', $record))
            ->action(function (Pengajuan $record) {
                $this->jalankan(fn () => (new BatalkanPengajuan)->handle(auth()->user(), $record), 'Pengajuan dibatalkan');
            });
    }

    protected function jalankan(\Closure $callback, string $pesanSukses): void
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
        $this->redirect(static::getResource()::getUrl('index'));
    }
}
