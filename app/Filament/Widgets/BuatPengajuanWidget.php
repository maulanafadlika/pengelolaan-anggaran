<?php

namespace App\Filament\Widgets;

use App\Enums\Peran;
use App\Filament\Resources\Pengajuans\PengajuanResource;
use Filament\Widgets\Widget;

class BuatPengajuanWidget extends Widget
{
    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.buat-pengajuan';

    public static function canView(): bool
    {
        return auth()->user()->hasRole(Peran::Staf->value);
    }

    protected function getViewData(): array
    {
        return [
            'urlBuat' => PengajuanResource::getUrl('create'),
        ];
    }
}
