<?php

namespace App\Actions\Anggaran;

use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Enums\StatusTahunAnggaran;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Services\AuditPerubahan;
use App\Services\NotifikasiStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AjukanKeCeo
{
    public function handle(User $pengguna, TahunAnggaran $tahunAnggaran): TahunAnggaran
    {
        Gate::forUser($pengguna)->authorize('ajukanKeCeo', $tahunAnggaran);

        return DB::transaction(function () use ($pengguna, $tahunAnggaran) {
            $tahunAnggaran = TahunAnggaran::whereKey($tahunAnggaran->id)->lockForUpdate()->firstOrFail();

            if ($tahunAnggaran->status !== StatusTahunAnggaran::Penyusunan) {
                throw ValidationException::withMessages([
                    'status' => 'Data sudah diproses pengguna lain.',
                ]);
            }

            $belumDisetujui = $tahunAnggaran->anggaranDivisi()
                ->where('status', '!=', StatusRab::Disetujui)
                ->exists();

            if ($belumDisetujui) {
                throw ValidationException::withMessages([
                    'status' => 'Semua RAB divisi harus berstatus Disetujui sebelum diajukan ke CEO.',
                ]);
            }

            $tahunAnggaran->status = StatusTahunAnggaran::Diajukan;
            $perubahan = AuditPerubahan::dariDirty($tahunAnggaran);
            $tahunAnggaran->save();

            activity()
                ->performedOn($tahunAnggaran)
                ->causedBy($pengguna)
                ->event('ajukan_ke_ceo')
                ->withProperties($perubahan)
                ->log('Mengajukan anggaran ke CEO');

            app(NotifikasiStatus::class)->kePeran(Peran::Ceo->value, "Anggaran tahun {$tahunAnggaran->tahun} menunggu penetapan Anda");

            return $tahunAnggaran;
        });
    }
}
