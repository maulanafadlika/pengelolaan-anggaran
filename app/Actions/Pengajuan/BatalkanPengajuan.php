<?php

namespace App\Actions\Pengajuan;

use App\Enums\StatusPengajuan;
use App\Models\Pengajuan;
use App\Models\User;
use App\Services\AuditPerubahan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BatalkanPengajuan
{
    public function handle(User $pengguna, Pengajuan $pengajuan): Pengajuan
    {
        Gate::forUser($pengguna)->authorize('batalkan', $pengajuan);

        return DB::transaction(function () use ($pengguna, $pengajuan) {
            $pengajuan = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();

            if ($pengajuan->status !== StatusPengajuan::MenungguKadiv) {
                throw ValidationException::withMessages([
                    'status' => 'Data sudah diproses pengguna lain.',
                ]);
            }

            $pengajuan->status = StatusPengajuan::Dibatalkan;
            $perubahan = AuditPerubahan::dariDirty($pengajuan);
            $pengajuan->save();

            activity()
                ->performedOn($pengajuan)
                ->causedBy($pengguna)
                ->event('batalkan_pengajuan')
                ->withProperties($perubahan)
                ->log("Membatalkan pengajuan {$pengajuan->nomor}");

            return $pengajuan;
        });
    }
}
