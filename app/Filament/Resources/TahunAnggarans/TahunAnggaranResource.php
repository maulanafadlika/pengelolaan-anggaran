<?php

namespace App\Filament\Resources\TahunAnggarans;

use App\Filament\Resources\TahunAnggarans\Pages\ListTahunAnggarans;
use App\Filament\Resources\TahunAnggarans\Tables\TahunAnggaransTable;
use App\Models\TahunAnggaran;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TahunAnggaranResource extends Resource
{
    protected static ?string $model = TahunAnggaran::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?string $modelLabel = 'Periode Anggaran';

    protected static ?string $pluralModelLabel = 'Periode Anggaran';

    protected static string|UnitEnum|null $navigationGroup = 'Anggaran Tahunan';

    public static function table(Table $table): Table
    {
        return TahunAnggaransTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTahunAnggarans::route('/'),
        ];
    }
}
