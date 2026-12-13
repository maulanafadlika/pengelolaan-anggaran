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

class SetujuiRab
{
    public function handle(User $pengguna, AnggaranDivisi $anggaranDivisi): AnggaranDivisi
    {
        Gate::forUser($pengguna)->authorize('setujui', $anggaranDivisi);

        return DB::transaction(function () use ($pengguna, $anggaranDivisi) {
            $anggaranDivisi = AnggaranDivisi::whereKey($anggaranDivisi->id)->lockForUpdate()->firstOrFail();

            if ($anggaranDivisi->status !== StatusRab::Dikirim) {
                throw ValidationException::withMessages([
                    'status' => 'Data sudah diproses pengguna lain.',
                ]);
            }

            $anggaranDivisi->status = StatusRab::Disetujui;
            $perubahan = AuditPerubahan::dariDirty($anggaranDivisi);
            $anggaranDivisi->save();

            activity()
                ->performedOn($anggaranDivisi)
                ->causedBy($pengguna)
                ->event('setujui_rab')
                ->withProperties($perubahan)
                ->log('Menyetujui RAB divisi');

            app(NotifikasiStatus::class)->kePeranDiDivisi(Peran::KepalaDivisi->value, $anggaranDivisi->divisi_id, 'RAB divisi Anda disetujui CFO');

            return $anggaranDivisi;
        });
    }
}
