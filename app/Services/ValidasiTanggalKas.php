<?php

namespace App\Services;

use App\Enums\StatusTahunAnggaran;
use App\Models\TahunAnggaran;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Tanggal transaksi kas (masuk/keluar yang dicatat manual) wajib berada di tahun
 * anggaran yang sedang Aktif (SRS 6.4). Dipakai bersama oleh CatatKasMasuk dan
 * CatatKasKeluar supaya aturannya tidak ditulis dua kali.
 */
class ValidasiTanggalKas
{
    public static function pastikanDiTahunAktif(string $tanggal): void
    {
        $tahunAktif = TahunAnggaran::where('status', StatusTahunAnggaran::Aktif)->value('tahun');

        if ($tahunAktif === null) {
            throw ValidationException::withMessages([
                'tanggal' => 'Belum ada tahun anggaran aktif.',
            ]);
        }

        if ((int) Carbon::parse($tanggal)->format('Y') !== $tahunAktif) {
            throw ValidationException::withMessages([
                'tanggal' => "Tanggal harus berada di tahun anggaran aktif ({$tahunAktif}).",
            ]);
        }
    }
}
