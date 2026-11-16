<?php

namespace App\Filament\Resources\AnggaranDivisis\Pages;

use App\Filament\Resources\AnggaranDivisis\AnggaranDivisiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAnggaranDivisis extends ListRecords
{
    protected static string $resource = AnggaranDivisiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
