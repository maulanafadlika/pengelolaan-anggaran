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

class KembalikanAnggaran
{
    public function handle(User $pengguna, TahunAnggaran $tahunAnggaran, string $catatan): TahunAnggaran
    {
        Gate::forUser($pengguna)->authorize('kembalikan', $tahunAnggaran);

        if (trim($catatan) === '') {
            throw ValidationException::withMessages([
                'catatan' => 'Catatan pengembalian wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($pengguna, $tahunAnggaran, $catatan) {
            $tahunAnggaran = TahunAnggaran::whereKey($tahunAnggaran->id)->lockForUpdate()->firstOrFail();

            if ($tahunAnggaran->status !== StatusTahunAnggaran::Diajukan) {
                throw ValidationException::withMessages([
                    'status' => 'Data sudah diproses pengguna lain.',
                ]);
            }

            $tahunAnggaran->status = StatusTahunAnggaran::Penyusunan;
            $perubahan = AuditPerubahan::dariDirty($tahunAnggaran);
            $tahunAnggaran->save();

            $tahunAnggaran->catatanRevisi()->create([
                'user_id' => $pengguna->id,
                'aksi' => 'kembalikan_anggaran',
                'catatan' => $catatan,
            ]);

            activity()
                ->performedOn($tahunAnggaran)
                ->causedBy($pengguna)
                ->event('kembalikan_anggaran')
                ->withProperties([...$perubahan, 'catatan' => $catatan])
                ->log('Mengembalikan anggaran ke CFO');

            app(NotifikasiStatus::class)->kePeran(Peran::Cfo->value, "Anggaran tahun {$tahunAnggaran->tahun} dikembalikan CEO untuk direvisi");

            return $tahunAnggaran;
        });
    }
}
