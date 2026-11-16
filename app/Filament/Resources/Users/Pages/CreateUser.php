<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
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
        $record = static::getModel()::create($data);

        $record->syncRoles([$this->peran]);

        return $record;
    }
}
