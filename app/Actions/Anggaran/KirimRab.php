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

class KirimRab
{
    public function handle(User $pengguna, AnggaranDivisi $anggaranDivisi): AnggaranDivisi
    {
        Gate::forUser($pengguna)->authorize('kirim', $anggaranDivisi);

        return DB::transaction(function () use ($pengguna, $anggaranDivisi) {
            $anggaranDivisi = AnggaranDivisi::whereKey($anggaranDivisi->id)->lockForUpdate()->firstOrFail();

            if (! in_array($anggaranDivisi->status, [StatusRab::Draf, StatusRab::Dikembalikan], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Data sudah diproses pengguna lain.',
                ]);
            }

            if ($anggaranDivisi->posAnggaran()->count() === 0) {
                throw ValidationException::withMessages([
                    'pos' => 'RAB harus memiliki minimal satu pos anggaran sebelum dikirim.',
                ]);
            }

            $anggaranDivisi->status = StatusRab::Dikirim;
            $perubahan = AuditPerubahan::dariDirty($anggaranDivisi);
            $anggaranDivisi->save();

            activity()
                ->performedOn($anggaranDivisi)
                ->causedBy($pengguna)
                ->event('kirim_rab')
                ->withProperties($perubahan)
                ->log('Mengirim RAB divisi');

            app(NotifikasiStatus::class)->kePeran(Peran::Cfo->value, 'RAB divisi menunggu telaah Anda');

            return $anggaranDivisi;
        });
    }
}
