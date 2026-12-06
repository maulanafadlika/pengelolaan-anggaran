<?php

namespace App\Filament\Resources\Pengajuans\Schemas;

use App\Enums\JenisPengajuan;
use App\Models\PosAnggaran;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class PengajuanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pengajuan')
                    ->schema([
                        Radio::make('jenis')
                            ->label('Jenis')
                            ->options([
                                JenisPengajuan::Reimburse->value => 'Reimburse',
                                JenisPengajuan::PermintaanDana->value => 'Permintaan Dana',
                            ])
                            ->required()
                            ->live()
                            ->inline(),
                        Select::make('pos_anggaran_id')
                            ->label('Pos Anggaran')
                            ->options(fn () => static::posAktifMilikPengguna())
                            ->searchable()
                            ->required(),
                        TextInput::make('nominal')
                            ->label('Nominal (Rp)')
                            ->numeric()
                            ->required()
                            ->minValue(1),
                        DatePicker::make('tanggal_transaksi')
                            ->label('Tanggal Transaksi')
                            ->required()
                            ->maxDate(fn (Get $get) => $get('jenis') === JenisPengajuan::Reimburse->value ? now() : null),
                        Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->required()
                            ->minLength(10)
                            ->maxLength(500)
                            ->columnSpanFull(),
                        FileUpload::make('bukti_nota_paths')
                            ->label('Bukti Nota')
                            ->multiple()
                            ->disk('local')
                            ->directory('bukti-nota')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                            ->maxSize(5120)
                            ->maxFiles(5)
                            ->visible(fn (Get $get) => $get('jenis') === JenisPengajuan::Reimburse->value)
                            ->required(fn (Get $get) => $get('jenis') === JenisPengajuan::Reimburse->value)
                            ->saveUploadedFileUsing(function ($file, $livewire) {
                                $path = $file->store('bukti-nota', 'local');

                                $livewire->buktiNotaMeta[$path] = [
                                    'nama_asli' => $file->getClientOriginalName(),
                                    'mime' => $file->getMimeType(),
                                    'ukuran' => $file->getSize(),
                                ];

                                return $path;
                            })
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    protected static function posAktifMilikPengguna(): array
    {
        $pengguna = Auth::user();

        return PosAnggaran::query()
            ->with('kategoriPos')
            ->whereHas('anggaranDivisi', function ($query) use ($pengguna) {
                $query->where('divisi_id', $pengguna->divisi_id)
                    ->whereHas('tahunAnggaran', fn ($q) => $q->where('status', 'aktif'));
            })
            ->get()
            ->mapWithKeys(fn (PosAnggaran $pos) => [$pos->id => "{$pos->kategoriPos->nama} — {$pos->uraian}"])
            ->toArray();
    }
}
