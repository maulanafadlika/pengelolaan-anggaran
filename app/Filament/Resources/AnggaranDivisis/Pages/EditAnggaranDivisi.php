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

    /** @var array<int, array{kategori_pos_id: mixed, uraian: mixed, nominal: mixed}> */
    protected array $posSebelum = [];

    protected function beforeSave(): void
    {
        $this->posSebelum = $this->ambilPosSekarang();
    }

    protected function afterSave(): void
    {
        $posSesudah = $this->ambilPosSekarang();

        $ditambah = array_diff_key($posSesudah, $this->posSebelum);
        $dihapus = array_diff_key($this->posSebelum, $posSesudah);
        $diubah = [];

        foreach (array_intersect_key($posSesudah, $this->posSebelum) as $id => $baru) {
            if ($baru !== $this->posSebelum[$id]) {
                $diubah[$id] = ['old' => $this->posSebelum[$id], 'new' => $baru];
            }
        }

        if ($ditambah === [] && $dihapus === [] && $diubah === []) {
            return;
        }

        activity()
            ->performedOn($this->record)
            ->causedBy(auth()->user())
            ->event('ubah_pos_rab')
            ->withProperties(['ditambah' => $ditambah, 'dihapus' => $dihapus, 'diubah' => $diubah])
            ->log("Mengubah pos RAB (divisi_id {$this->record->divisi_id}, tahun_anggaran_id {$this->record->tahun_anggaran_id})");
    }

    /** @return array<int, array{kategori_pos_id: mixed, uraian: mixed, nominal: mixed}> */
    protected function ambilPosSekarang(): array
    {
        return $this->record->posAnggaran()
            ->get(['id', 'kategori_pos_id', 'uraian', 'nominal'])
            ->mapWithKeys(fn ($pos) => [$pos->id => $pos->only(['kategori_pos_id', 'uraian', 'nominal'])])
            ->all();
    }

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
