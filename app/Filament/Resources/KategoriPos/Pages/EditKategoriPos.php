<?php

namespace App\Filament\Resources\KategoriPos\Pages;

use App\Filament\Resources\KategoriPos\KategoriPosResource;
use App\Services\AuditPerubahan;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditKategoriPos extends EditRecord
{
    protected static string $resource = KategoriPosResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->fill($data);
        $perubahan = AuditPerubahan::dariDirty($record);
        $record->save();

        if ($perubahan['attributes'] !== []) {
            activity()
                ->performedOn($record)
                ->causedBy(auth()->user())
                ->event('updated')
                ->withProperties($perubahan)
                ->log("Mengubah kategori pos {$record->nama}");
        }

        return $record;
    }
}
