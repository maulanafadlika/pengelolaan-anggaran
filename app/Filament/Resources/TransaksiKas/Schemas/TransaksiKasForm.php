<?php

namespace App\Filament\Resources\TransaksiKas\Schemas;

use App\Enums\JenisKas;
use App\Enums\StatusTahunAnggaran;
use App\Models\PosAnggaran;
use App\Models\TahunAnggaran;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class TransaksiKasForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Transaksi Kas')
                    ->schema([
                        Radio::make('jenis')
                            ->label('Jenis')
                            ->options([
                                JenisKas::Masuk->value => 'Masuk',
                                JenisKas::Keluar->value => 'Keluar',
                            ])
                            ->required()
                            ->live()
                            ->inline(),
                        Select::make('pos_anggaran_id')
                            ->label('Pos Anggaran')
                            ->options(fn () => static::posAktif())
                            ->searchable()
                            ->visible(fn (Get $get) => $get('jenis') === JenisKas::Keluar->value)
                            ->required(fn (Get $get) => $get('jenis') === JenisKas::Keluar->value),
                        TextInput::make('nominal')
                            ->label('Nominal (Rp)')
                            ->numeric()
                            ->required()
                            ->minValue(1),
                        DatePicker::make('tanggal')
                            ->label('Tanggal')
                            ->required()
                            ->default(now())
                            ->helperText('Harus berada di tahun anggaran yang sedang Aktif.')
                            ->minDate(fn () => ($tahun = static::tahunAktif()) ? "{$tahun}-01-01" : null)
                            ->maxDate(fn () => ($tahun = static::tahunAktif()) ? "{$tahun}-12-31" : null),
                        Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    protected static function tahunAktif(): ?int
    {
        return TahunAnggaran::where('status', StatusTahunAnggaran::Aktif->value)->value('tahun');
    }

    protected static function posAktif(): array
    {
        return PosAnggaran::query()
            ->whereHas('anggaranDivisi.tahunAnggaran', fn ($q) => $q->where('status', 'aktif'))
            ->with(['kategoriPos', 'anggaranDivisi.divisi'])
            ->get()
            ->mapWithKeys(fn (PosAnggaran $pos) => [
                $pos->id => "{$pos->anggaranDivisi->divisi->nama} — {$pos->kategoriPos->nama} — {$pos->uraian}",
            ])
            ->toArray();
    }
}
