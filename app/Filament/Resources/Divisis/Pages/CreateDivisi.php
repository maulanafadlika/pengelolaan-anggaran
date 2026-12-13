<?php

namespace App\Filament\Resources\Divisis\Pages;

use App\Filament\Resources\Divisis\DivisiResource;
use App\Services\AuditPerubahan;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateDivisi extends CreateRecord
{
    protected static string $resource = DivisiResource::class;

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
            ->log("Membuat divisi {$record->nama}");

        return $record;
    }
}
