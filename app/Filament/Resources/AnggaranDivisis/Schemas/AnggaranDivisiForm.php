<?php

namespace App\Filament\Resources\AnggaranDivisis\Schemas;

use App\Enums\StatusRab;
use App\Models\KategoriPos;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AnggaranDivisiForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pos Anggaran')
                    ->schema([
                        Repeater::make('posAnggaran')
                            ->label('Pos')
                            ->relationship()
                            ->schema([
                                Select::make('kategori_pos_id')
                                    ->label('Kategori Pos')
                                    ->options(fn () => KategoriPos::where('is_active', true)->pluck('nama', 'id'))
                                    ->required()
                                    ->distinct()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                                TextInput::make('uraian')
                                    ->label('Uraian')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('nominal')
                                    ->label('Nominal (Rp)')
                                    ->numeric()
                                    ->required()
                                    ->minValue(1),
                            ])
                            ->columns(3)
                            ->addActionLabel('Tambah Pos')
                            ->disabled(fn ($record) => $record === null || ! in_array($record->status, [StatusRab::Draf, StatusRab::Dikembalikan], true))
                            ->reorderable(false),
                    ]),
            ]);
    }
}
