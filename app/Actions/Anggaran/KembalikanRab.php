<?php

namespace App\Actions\Anggaran;

use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Models\AnggaranDivisi;
use App\Models\User;
use App\Services\AuditPerubahan;
use App\Services\NotifikasiStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class KembalikanRab
{
    public function handle(User $pengguna, AnggaranDivisi $anggaranDivisi, string $catatan): AnggaranDivisi
    {
        Gate::forUser($pengguna)->authorize('kembalikan', $anggaranDivisi);

        if (trim($catatan) === '') {
            throw ValidationException::withMessages([
                'catatan' => 'Catatan pengembalian wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($pengguna, $anggaranDivisi, $catatan) {
            $anggaranDivisi = AnggaranDivisi::whereKey($anggaranDivisi->id)->lockForUpdate()->firstOrFail();

            if ($anggaranDivisi->status !== StatusRab::Dikirim) {
                throw ValidationException::withMessages([
                    'status' => 'Data sudah diproses pengguna lain.',
                ]);
            }

            $anggaranDivisi->status = StatusRab::Dikembalikan;
            $perubahan = AuditPerubahan::dariDirty($anggaranDivisi);
            $anggaranDivisi->save();

            $anggaranDivisi->catatanRevisi()->create([
                'user_id' => $pengguna->id,
                'aksi' => 'kembalikan_rab',
                'catatan' => $catatan,
            ]);

            activity()
                ->performedOn($anggaranDivisi)
                ->causedBy($pengguna)
                ->event('kembalikan_rab')
                ->withProperties([...$perubahan, 'catatan' => $catatan])
                ->log('Mengembalikan RAB divisi');

            app(NotifikasiStatus::class)->kePeranDiDivisi(Peran::KepalaDivisi->value, $anggaranDivisi->divisi_id, 'RAB divisi Anda dikembalikan untuk direvisi');

            return $anggaranDivisi;
        });
    }
}
