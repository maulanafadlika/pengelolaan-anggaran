<?php

namespace App\Filament\Resources\AnggaranDivisis\Pages;

use App\Filament\Resources\AnggaranDivisis\AnggaranDivisiResource;
use Filament\Resources\Pages\ListRecords;

class ListAnggaranDivisis extends ListRecords
{
    protected static string $resource = AnggaranDivisiResource::class;

    // Tidak ada aksi "Buat": RAB divisi dibuat otomatis oleh Action BukaPeriode
    // untuk tiap divisi aktif saat CFO membuka periode anggaran (lihat CLAUDE.md,
    // bagian M2). Tidak ada jalur pembuatan RAB manual oleh pengguna mana pun.
}
