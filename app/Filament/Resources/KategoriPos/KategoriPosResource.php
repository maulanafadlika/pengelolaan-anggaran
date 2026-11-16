<?php

namespace App\Filament\Resources\KategoriPos;

use App\Filament\Resources\KategoriPos\Pages\CreateKategoriPos;
use App\Filament\Resources\KategoriPos\Pages\EditKategoriPos;
use App\Filament\Resources\KategoriPos\Pages\ListKategoriPos;
use App\Filament\Resources\KategoriPos\Schemas\KategoriPosForm;
use App\Filament\Resources\KategoriPos\Tables\KategoriPosTable;
use App\Models\KategoriPos;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class KategoriPosResource extends Resource
{
    protected static ?string $model = KategoriPos::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $modelLabel = 'Kategori Pos';

    protected static ?string $pluralModelLabel = 'Kategori Pos';

    protected static string|UnitEnum|null $navigationGroup = 'Data Master';

    public static function form(Schema $schema): Schema
    {
        return KategoriPosForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KategoriPosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKategoriPos::route('/'),
            'create' => CreateKategoriPos::route('/create'),
            'edit' => EditKategoriPos::route('/{record}/edit'),
        ];
    }
}
