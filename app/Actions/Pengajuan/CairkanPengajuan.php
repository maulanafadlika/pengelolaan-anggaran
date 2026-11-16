<?php

namespace App\Actions\Pengajuan;

use App\Enums\JenisKas;
use App\Enums\StatusPengajuan;
use App\Models\Pengajuan;
use App\Models\PosAnggaran;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Services\NotifikasiStatus;
use App\Services\Penomoran;
use App\Services\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CairkanPengajuan
{
    public function handle(User $pengguna, Pengajuan $pengajuan): Pengajuan
    {
        Gate::forUser($pengguna)->authorize('cairkan', $pengajuan);

        return DB::transaction(function () use ($pengguna, $pengajuan) {
            $pengajuan = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();

            if ($pengajuan->status !== StatusPengajuan::MenungguCfo) {
                throw ValidationException::withMessages([
                    'status' => 'Data sudah diproses pengguna lain.',
                ]);
            }

            $posAnggaran = PosAnggaran::whereKey($pengajuan->pos_anggaran_id)->lockForUpdate()->firstOrFail();
            $sisa = $posAnggaran->nominal - $posAnggaran->realisasi;

            if ($pengajuan->nominal > $sisa) {
                throw ValidationException::withMessages([
                    'nominal' => 'Pencairan melebihi sisa pos anggaran ('.Rupiah::format($sisa).').',
                ]);
            }

            $transaksiKas = new TransaksiKas([
                'pos_anggaran_id' => $posAnggaran->id,
                'pengajuan_id' => $pengajuan->id,
                'nominal' => $pengajuan->nominal,
                'tanggal' => now()->toDateString(),
                'keterangan' => "Pencairan pengajuan {$pengajuan->nomor}",
            ]);
            $transaksiKas->nomor = app(Penomoran::class)->berikutnya('KK');
            $transaksiKas->jenis = JenisKas::Keluar;
            $transaksiKas->dicatat_oleh = $pengguna->id;
            $transaksiKas->save();

            $posAnggaran->realisasi += $pengajuan->nominal;
            $posAnggaran->save();

            $pengajuan->status = StatusPengajuan::Dicairkan;
            $pengajuan->save();

            activity()
                ->performedOn($pengajuan)
                ->causedBy($pengguna)
                ->event('cairkan_pengajuan')
                ->log("Mencairkan pengajuan {$pengajuan->nomor}");

            app(NotifikasiStatus::class)->kePengguna($pengajuan->user, "Pengajuan {$pengajuan->nomor} telah dicairkan");

            return $pengajuan;
        });
    }
}
