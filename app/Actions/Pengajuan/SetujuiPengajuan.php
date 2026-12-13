<?php

namespace App\Actions\Pengajuan;

use App\Enums\KeputusanPersetujuan;
use App\Enums\Peran;
use App\Enums\StatusPengajuan;
use App\Enums\TahapPersetujuan;
use App\Models\Pengajuan;
use App\Models\User;
use App\Services\AuditPerubahan;
use App\Services\NotifikasiStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SetujuiPengajuan
{
    public function handle(User $pengguna, Pengajuan $pengajuan): Pengajuan
    {
        Gate::forUser($pengguna)->authorize('setujui', $pengajuan);

        return DB::transaction(function () use ($pengguna, $pengajuan) {
            $pengajuan = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();

            if ($pengajuan->status !== StatusPengajuan::MenungguKadiv) {
                throw ValidationException::withMessages([
                    'status' => 'Data sudah diproses pengguna lain.',
                ]);
            }

            $pengajuan->status = StatusPengajuan::MenungguCfo;
            $perubahan = AuditPerubahan::dariDirty($pengajuan);
            $pengajuan->save();

            $pengajuan->persetujuan()->create([
                'user_id' => $pengguna->id,
                'tahap' => TahapPersetujuan::Kadiv->value,
                'keputusan' => KeputusanPersetujuan::Setuju->value,
            ]);

            activity()
                ->performedOn($pengajuan)
                ->causedBy($pengguna)
                ->event('setujui_pengajuan')
                ->withProperties($perubahan)
                ->log("Menyetujui pengajuan {$pengajuan->nomor}");

            app(NotifikasiStatus::class)->kePeran(Peran::Cfo->value, "Pengajuan {$pengajuan->nomor} menunggu verifikasi Anda");

            return $pengajuan;
        });
    }
}
