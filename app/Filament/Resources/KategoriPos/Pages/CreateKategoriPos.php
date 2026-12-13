<?php

namespace App\Filament\Resources\KategoriPos\Pages;

use App\Filament\Resources\KategoriPos\KategoriPosResource;
use App\Services\AuditPerubahan;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateKategoriPos extends CreateRecord
{
    protected static string $resource = KategoriPosResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $record = static::getModel()::make($data);
        $perubahan = AuditPerubahan::dariDirty($record);
        $record->save();

        activity()
            ->performedOn($record)
            ->causedBy(auth()->user())
            ->event('created')
            ->withProperties($perubahan)
            ->log("Membuat kategori pos {$record->nama}");

        return $record;
    }
}
