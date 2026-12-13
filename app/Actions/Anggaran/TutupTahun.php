<?php

namespace App\Actions\Anggaran;

use App\Enums\Peran;
use App\Enums\StatusPengajuan;
use App\Enums\StatusTahunAnggaran;
use App\Models\Pengajuan;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Services\AuditPerubahan;
use App\Services\NotifikasiStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengarsipkan tahun anggaran yang sudah Aktif menjadi Selesai, supaya tahun
 * anggaran berikutnya bisa ditetapkan (TetapkanAnggaran menolak bila masih ada
 * tahun lain berstatus Aktif). Pos anggaran tahun yang Selesai tidak bisa lagi
 * dipakai untuk pengajuan baru maupun kas keluar langsung, tapi datanya tetap
 * tersimpan utuh untuk laporan dan audit.
 *
 * Tidak mensyaratkan realisasi 100% (sisa anggaran di akhir tahun itu wajar),
 * tapi menolak penutupan bila masih ada Pengajuan berstatus Menunggu Kadiv/CFO
 * di tahun itu, supaya tidak ada pencairan yang terjadi setelah tahunnya Selesai.
 */
class TutupTahun
{
    public function handle(User $pengguna, TahunAnggaran $tahunAnggaran): TahunAnggaran
    {
        Gate::forUser($pengguna)->authorize('tutup', $tahunAnggaran);

        return DB::transaction(function () use ($pengguna, $tahunAnggaran) {
            $tahunAnggaran = TahunAnggaran::whereKey($tahunAnggaran->id)->lockForUpdate()->firstOrFail();

            if ($tahunAnggaran->status !== StatusTahunAnggaran::Aktif) {
                throw ValidationException::withMessages([
                    'status' => 'Data sudah diproses pengguna lain.',
                ]);
            }

            $jumlahMenggantung = Pengajuan::whereIn('status', [StatusPengajuan::MenungguKadiv, StatusPengajuan::MenungguCfo])
                ->whereHas('posAnggaran.anggaranDivisi', fn ($q) => $q->where('tahun_anggaran_id', $tahunAnggaran->id))
                ->count();

            if ($jumlahMenggantung > 0) {
                throw ValidationException::withMessages([
                    'status' => "Tidak bisa menutup: masih ada {$jumlahMenggantung} pengajuan menunggu keputusan di tahun ini.",
                ]);
            }

            $tahunAnggaran->status = StatusTahunAnggaran::Selesai;
            $perubahan = AuditPerubahan::dariDirty($tahunAnggaran);
            $tahunAnggaran->save();

            activity()
                ->performedOn($tahunAnggaran)
                ->causedBy($pengguna)
                ->event('tutup_tahun')
                ->withProperties($perubahan)
                ->log("Menutup tahun anggaran {$tahunAnggaran->tahun}");

            app(NotifikasiStatus::class)->kePeran(Peran::Cfo->value, "Tahun anggaran {$tahunAnggaran->tahun} telah ditutup");

            return $tahunAnggaran;
        });
    }
}
