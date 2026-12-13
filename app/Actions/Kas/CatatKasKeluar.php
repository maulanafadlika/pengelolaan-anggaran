<?php

namespace App\Actions\Kas;

use App\Enums\JenisKas;
use App\Enums\StatusTahunAnggaran;
use App\Models\PosAnggaran;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Services\AuditPerubahan;
use App\Services\Penomoran;
use App\Services\Rupiah;
use App\Services\ValidasiTanggalKas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CatatKasKeluar
{
    public function handle(User $pengguna, array $data): TransaksiKas
    {
        Gate::forUser($pengguna)->authorize('create', TransaksiKas::class);

        if (($data['nominal'] ?? 0) <= 0) {
            throw ValidationException::withMessages([
                'nominal' => 'Nominal harus lebih dari 0.',
            ]);
        }

        ValidasiTanggalKas::pastikanDiTahunAktif($data['tanggal']);

        return DB::transaction(function () use ($pengguna, $data) {
            $posAnggaran = PosAnggaran::whereKey($data['pos_anggaran_id'])->lockForUpdate()->firstOrFail();

            $this->pastikanPosAktif($posAnggaran);

            if ($data['nominal'] > $posAnggaran->sisa()) {
                throw ValidationException::withMessages([
                    'nominal' => 'Nominal melebihi sisa pos anggaran ('.Rupiah::format($posAnggaran->sisa()).').',
                ]);
            }

            $transaksiKas = new TransaksiKas([
                'pos_anggaran_id' => $posAnggaran->id,
                'nominal' => $data['nominal'],
                'tanggal' => $data['tanggal'],
                'keterangan' => $data['keterangan'],
            ]);
            $transaksiKas->nomor = app(Penomoran::class)->berikutnya('KK');
            $transaksiKas->jenis = JenisKas::Keluar;
            $transaksiKas->dicatat_oleh = $pengguna->id;
            $perubahan = AuditPerubahan::dariDirty($transaksiKas);
            $transaksiKas->save();

            $posAnggaran->realisasi += $data['nominal'];
            $posAnggaran->save();

            activity()
                ->performedOn($transaksiKas)
                ->causedBy($pengguna)
                ->event('catat_kas_keluar')
                ->withProperties($perubahan)
                ->log("Mencatat kas keluar {$transaksiKas->nomor}");

            return $transaksiKas;
        });
    }

    protected function pastikanPosAktif(PosAnggaran $posAnggaran): void
    {
        $tahunAnggaran = $posAnggaran->anggaranDivisi()->with('tahunAnggaran')->firstOrFail()->tahunAnggaran;

        if ($tahunAnggaran->status !== StatusTahunAnggaran::Aktif) {
            throw ValidationException::withMessages([
                'pos_anggaran_id' => 'Pos anggaran harus berada di tahun anggaran yang Aktif.',
            ]);
        }
    }
}
