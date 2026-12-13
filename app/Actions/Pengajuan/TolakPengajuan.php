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

class TolakPengajuan
{
    public function handle(User $pengguna, Pengajuan $pengajuan, string $alasan): Pengajuan
    {
        Gate::forUser($pengguna)->authorize('tolak', $pengajuan);

        if (trim($alasan) === '') {
            throw ValidationException::withMessages([
                'alasan' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($pengguna, $pengajuan, $alasan) {
            $pengajuan = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();

            if (! in_array($pengajuan->status, [StatusPengajuan::MenungguKadiv, StatusPengajuan::MenungguCfo], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Data sudah diproses pengguna lain.',
                ]);
            }

            $pengajuan->status = StatusPengajuan::Ditolak;
            $perubahan = AuditPerubahan::dariDirty($pengajuan);
            $pengajuan->save();

            $pengajuan->persetujuan()->create([
                'user_id' => $pengguna->id,
                'tahap' => $pengguna->hasRole(Peran::Cfo->value) ? TahapPersetujuan::Cfo->value : TahapPersetujuan::Kadiv->value,
                'keputusan' => KeputusanPersetujuan::Tolak->value,
                'alasan' => $alasan,
            ]);

            activity()
                ->performedOn($pengajuan)
                ->causedBy($pengguna)
                ->event('tolak_pengajuan')
                ->withProperties([...$perubahan, 'alasan' => $alasan])
                ->log("Menolak pengajuan {$pengajuan->nomor}");

            app(NotifikasiStatus::class)->kePengguna($pengajuan->user, "Pengajuan {$pengajuan->nomor} ditolak");

            return $pengajuan;
        });
    }
}
