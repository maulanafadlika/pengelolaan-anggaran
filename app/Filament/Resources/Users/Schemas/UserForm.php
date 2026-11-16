<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Peran;
use App\Models\Divisi;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    protected const PERAN_TANPA_DIVISI = [
        Peran::Cfo->value,
        Peran::Ceo->value,
        Peran::AdminIt->value,
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Akun')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                            ->maxLength(255),
                        Select::make('peran')
                            ->label('Peran')
                            ->options(array_combine(
                                array_map(fn (Peran $peran) => $peran->value, Peran::cases()),
                                array_map(fn (Peran $peran) => str($peran->value)->replace('_', ' ')->title()->toString(), Peran::cases()),
                            ))
                            ->required()
                            ->live(),
                        Select::make('divisi_id')
                            ->label('Divisi')
                            ->options(fn () => Divisi::where('is_active', true)->pluck('nama', 'id'))
                            ->searchable()
                            ->required(fn ($get) => ! in_array($get('peran'), self::PERAN_TANPA_DIVISI, true))
                            ->visible(fn ($get) => ! in_array($get('peran'), self::PERAN_TANPA_DIVISI, true)),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                    ]),
            ]);
    }
}
