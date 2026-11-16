<?php

namespace App\Filament\Pages;

use App\Enums\Peran;
use App\Models\PosAnggaran;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RealisasiAnggaran extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.realisasi-anggaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $title = 'Realisasi Anggaran';

    public static function canAccess(): bool
    {
        /** @var User $pengguna */
        $pengguna = auth()->user();

        return $pengguna->hasRole([Peran::KepalaDivisi->value, Peran::Cfo->value, Peran::Ceo->value]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->queryUntukPengguna())
            ->columns([
                TextColumn::make('anggaranDivisi.divisi.nama')
                    ->label('Divisi'),
                TextColumn::make('kategoriPos.nama')
                    ->label('Kategori Pos'),
                TextColumn::make('uraian')
                    ->label('Uraian'),
                TextColumn::make('nominal')
                    ->label('Anggaran')
                    ->money('IDR', decimalPlaces: 0, locale: 'id'),
                TextColumn::make('realisasi')
                    ->label('Realisasi')
                    ->money('IDR', decimalPlaces: 0, locale: 'id'),
                TextColumn::make('serapan')
                    ->label('Serapan')
                    ->state(fn (PosAnggaran $record) => $record->nominal > 0
                        ? round(($record->realisasi / $record->nominal) * 100, 1).'%'
                        : '-')
                    ->badge()
                    ->color(fn (PosAnggaran $record) => $record->nominal > 0 && ($record->realisasi / $record->nominal) >= 0.9 ? 'warning' : 'gray'),
            ]);
    }

    protected function queryUntukPengguna(): Builder
    {
        /** @var User $pengguna */
        $pengguna = auth()->user();

        $query = PosAnggaran::query()->with(['kategoriPos', 'anggaranDivisi.divisi']);

        if ($pengguna->hasRole(Peran::KepalaDivisi->value)) {
            $query->whereHas('anggaranDivisi', fn ($q) => $q->where('divisi_id', $pengguna->divisi_id));
        }

        return $query;
    }
}
