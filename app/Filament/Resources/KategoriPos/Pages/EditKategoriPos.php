<?php

namespace App\Filament\Resources\KategoriPos\Pages;

use App\Filament\Resources\KategoriPos\KategoriPosResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKategoriPos extends EditRecord
{
    protected static string $resource = KategoriPosResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
