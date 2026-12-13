<?php

namespace App\Actions\Kas;

use App\Enums\JenisKas;
use App\Models\PosAnggaran;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Services\AuditPerubahan;
use App\Services\Penomoran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BuatTransaksiPembalik
{
    public function handle(User $pengguna, TransaksiKas $transaksiAsli, string $alasan): TransaksiKas
    {
        Gate::forUser($pengguna)->authorize('pembalik', $transaksiAsli);

        if (trim($alasan) === '') {
            throw ValidationException::withMessages([
                'alasan' => 'Alasan koreksi wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($pengguna, $transaksiAsli, $alasan) {
            $transaksiAsli = TransaksiKas::whereKey($transaksiAsli->id)->lockForUpdate()->firstOrFail();

            $jenisPembalik = $transaksiAsli->jenis === JenisKas::Keluar ? JenisKas::Masuk : JenisKas::Keluar;

            $pembalik = new TransaksiKas([
                'pos_anggaran_id' => $transaksiAsli->pos_anggaran_id,
                'nominal' => $transaksiAsli->nominal,
                'tanggal' => now()->toDateString(),
                'keterangan' => $alasan,
            ]);
            $pembalik->nomor = app(Penomoran::class)->berikutnya($jenisPembalik === JenisKas::Masuk ? 'KM' : 'KK');
            $pembalik->jenis = $jenisPembalik;
            $pembalik->dicatat_oleh = $pengguna->id;
            $pembalik->pembalik_dari_id = $transaksiAsli->id;
            $perubahan = AuditPerubahan::dariDirty($pembalik);
            $pembalik->save();

            if ($transaksiAsli->pos_anggaran_id && $transaksiAsli->jenis === JenisKas::Keluar) {
                $posAnggaran = PosAnggaran::whereKey($transaksiAsli->pos_anggaran_id)->lockForUpdate()->firstOrFail();
                $posAnggaran->realisasi -= $transaksiAsli->nominal;
                $posAnggaran->save();
            }

            activity()
                ->performedOn($pembalik)
                ->causedBy($pengguna)
                ->event('buat_transaksi_pembalik')
                ->withProperties([...$perubahan, 'alasan' => $alasan, 'transaksi_asli' => $transaksiAsli->nomor])
                ->log("Membuat transaksi pembalik untuk {$transaksiAsli->nomor}");

            return $pembalik;
        });
    }
}
