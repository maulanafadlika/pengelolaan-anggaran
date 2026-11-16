<?php

namespace App\Filament\Resources\KategoriPos\Pages;

use App\Filament\Resources\KategoriPos\KategoriPosResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKategoriPos extends ListRecords
{
    protected static string $resource = KategoriPosResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
