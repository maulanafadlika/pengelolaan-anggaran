<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Services\AuditPerubahan;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected ?string $peran = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['peran'] = $this->record->roles->first()?->name;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->peran = $data['peran'];
        unset($data['peran']);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->fill($data);
        $perubahan = AuditPerubahan::dariDirty($record, ['password', 'remember_token']);
        $record->save();

        $record->syncRoles([$this->peran]);

        if ($perubahan['attributes'] !== []) {
            activity()
                ->performedOn($record)
                ->causedBy(auth()->user())
                ->event('updated')
                ->withProperties($perubahan)
                ->log("Mengubah akun {$record->name}");
        }

        return $record;
    }
}
