<?php

namespace App\Filament\Resources\AnggaranDivisis\Pages;

use App\Filament\Resources\AnggaranDivisis\AnggaranDivisiResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAnggaranDivisi extends ViewRecord
{
    protected static string $resource = AnggaranDivisiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
