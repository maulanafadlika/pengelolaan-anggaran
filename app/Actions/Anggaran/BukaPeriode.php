<?php

namespace App\Actions\Anggaran;

use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Enums\StatusTahunAnggaran;
use App\Models\AnggaranDivisi;
use App\Models\Divisi;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Services\AuditPerubahan;
use App\Services\NotifikasiStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BukaPeriode
{
    public function handle(User $pengguna, int $tahun): TahunAnggaran
    {
        Gate::forUser($pengguna)->authorize('create', TahunAnggaran::class);

        return DB::transaction(function () use ($pengguna, $tahun) {
            $sudahAdaPenyusunan = TahunAnggaran::where('status', StatusTahunAnggaran::Penyusunan)
                ->lockForUpdate()
                ->exists();

            if ($sudahAdaPenyusunan) {
                throw ValidationException::withMessages([
                    'tahun' => 'Sudah ada periode anggaran berstatus Penyusunan. Selesaikan dahulu sebelum membuka periode baru.',
                ]);
            }

            if (TahunAnggaran::where('tahun', $tahun)->exists()) {
                throw ValidationException::withMessages([
                    'tahun' => 'Tahun anggaran ini sudah pernah dibuka.',
                ]);
            }

            $tahunAnggaran = new TahunAnggaran(['tahun' => $tahun]);
            $tahunAnggaran->status = StatusTahunAnggaran::Penyusunan;
            $perubahan = AuditPerubahan::dariDirty($tahunAnggaran);
            $tahunAnggaran->save();

            $this->buatRabUntukSetiapDivisiAktif($tahunAnggaran);

            activity()
                ->performedOn($tahunAnggaran)
                ->causedBy($pengguna)
                ->event('buka_periode')
                ->withProperties($perubahan)
                ->log("Membuka periode anggaran tahun {$tahun}");

            app(NotifikasiStatus::class)->kePeran(Peran::KepalaDivisi->value, "Periode anggaran tahun {$tahun} dibuka, silakan susun RAB");

            return $tahunAnggaran;
        });
    }

    protected function buatRabUntukSetiapDivisiAktif(TahunAnggaran $tahunAnggaran): void
    {
        Divisi::where('is_active', true)->get()->each(function (Divisi $divisi) use ($tahunAnggaran) {
            $anggaranDivisi = new AnggaranDivisi([
                'tahun_anggaran_id' => $tahunAnggaran->id,
                'divisi_id' => $divisi->id,
            ]);
            $anggaranDivisi->status = StatusRab::Draf;
            $anggaranDivisi->save();
        });
    }
}
