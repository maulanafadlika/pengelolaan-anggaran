<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Services\AuditPerubahan;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected ?string $peran = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->peran = $data['peran'];
        unset($data['peran']);

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $record = static::getModel()::make($data);
        $perubahan = AuditPerubahan::dariDirty($record, ['password', 'remember_token']);
        $record->save();

        $record->syncRoles([$this->peran]);

        activity()
            ->performedOn($record)
            ->causedBy(auth()->user())
            ->event('created')
            ->withProperties($perubahan)
            ->log("Membuat akun {$record->name}");

        return $record;
    }
}
