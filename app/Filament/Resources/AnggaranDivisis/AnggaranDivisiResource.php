<?php

namespace App\Filament\Resources\AnggaranDivisis;

use App\Filament\Resources\AnggaranDivisis\Pages\EditAnggaranDivisi;
use App\Filament\Resources\AnggaranDivisis\Pages\ListAnggaranDivisis;
use App\Filament\Resources\AnggaranDivisis\Pages\ViewAnggaranDivisi;
use App\Filament\Resources\AnggaranDivisis\Schemas\AnggaranDivisiForm;
use App\Filament\Resources\AnggaranDivisis\Schemas\AnggaranDivisiInfolist;
use App\Filament\Resources\AnggaranDivisis\Tables\AnggaranDivisisTable;
use App\Models\AnggaranDivisi;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AnggaranDivisiResource extends Resource
{
    protected static ?string $model = AnggaranDivisi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $modelLabel = 'RAB Divisi';

    protected static ?string $pluralModelLabel = 'RAB Divisi';

    protected static string|UnitEnum|null $navigationGroup = 'Anggaran Tahunan';

    public static function form(Schema $schema): Schema
    {
        return AnggaranDivisiForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AnggaranDivisiInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AnggaranDivisisTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        /** @var User $pengguna */
        $pengguna = auth()->user();

        return parent::getEloquentQuery()
            ->untukPengguna($pengguna)
            ->with(['tahunAnggaran', 'divisi', 'posAnggaran.kategoriPos', 'catatanRevisi.user']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnggaranDivisis::route('/'),
            'view' => ViewAnggaranDivisi::route('/{record}'),
            'edit' => EditAnggaranDivisi::route('/{record}/edit'),
        ];
    }
}
