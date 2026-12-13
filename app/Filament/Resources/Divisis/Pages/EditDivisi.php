<?php

namespace App\Filament\Resources\Divisis\Pages;

use App\Filament\Resources\Divisis\DivisiResource;
use App\Services\AuditPerubahan;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditDivisi extends EditRecord
{
    protected static string $resource = DivisiResource::class;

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
                ->log("Mengubah divisi {$record->nama}");
        }

        return $record;
    }
}
