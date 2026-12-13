<?php

namespace App\Actions\Anggaran;

use App\Enums\Peran;
use App\Enums\StatusTahunAnggaran;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Services\AuditPerubahan;
use App\Services\NotifikasiStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TetapkanAnggaran
{
    public function handle(User $pengguna, TahunAnggaran $tahunAnggaran): TahunAnggaran
    {
        Gate::forUser($pengguna)->authorize('tetapkan', $tahunAnggaran);

        return DB::transaction(function () use ($pengguna, $tahunAnggaran) {
            $tahunAnggaran = TahunAnggaran::whereKey($tahunAnggaran->id)->lockForUpdate()->firstOrFail();

            if ($tahunAnggaran->status !== StatusTahunAnggaran::Diajukan) {
                throw ValidationException::withMessages([
                    'status' => 'Data sudah diproses pengguna lain.',
                ]);
            }

            $tahunLainAktif = TahunAnggaran::where('status', StatusTahunAnggaran::Aktif)
                ->where('id', '!=', $tahunAnggaran->id)
                ->lockForUpdate()
                ->first();

            if ($tahunLainAktif) {
                throw ValidationException::withMessages([
                    'status' => "Tidak bisa menetapkan: masih ada tahun anggaran lain yang Aktif ({$tahunLainAktif->tahun}).",
                ]);
            }

            $tahunAnggaran->status = StatusTahunAnggaran::Aktif;
            $tahunAnggaran->ditetapkan_oleh = $pengguna->id;
            $tahunAnggaran->ditetapkan_at = now();
            $perubahan = AuditPerubahan::dariDirty($tahunAnggaran);
            $tahunAnggaran->save();

            activity()
                ->performedOn($tahunAnggaran)
                ->causedBy($pengguna)
                ->event('tetapkan_anggaran')
                ->withProperties($perubahan)
                ->log("Menetapkan anggaran tahun {$tahunAnggaran->tahun}");

            app(NotifikasiStatus::class)->kePeran(Peran::Cfo->value, "Anggaran tahun {$tahunAnggaran->tahun} telah ditetapkan dan aktif");

            return $tahunAnggaran;
        });
    }
}
