<?php

namespace App\Actions\Kas;

use App\Enums\JenisKas;
use App\Models\TransaksiKas;
use App\Models\User;
use App\Services\AuditPerubahan;
use App\Services\Penomoran;
use App\Services\ValidasiTanggalKas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CatatKasMasuk
{
    public function handle(User $pengguna, array $data): TransaksiKas
    {
        Gate::forUser($pengguna)->authorize('create', TransaksiKas::class);

        if (($data['nominal'] ?? 0) <= 0) {
            throw ValidationException::withMessages([
                'nominal' => 'Nominal harus lebih dari 0.',
            ]);
        }

        ValidasiTanggalKas::pastikanDiTahunAktif($data['tanggal']);

        return DB::transaction(function () use ($pengguna, $data) {
            $transaksiKas = new TransaksiKas([
                'nominal' => $data['nominal'],
                'tanggal' => $data['tanggal'],
                'keterangan' => $data['keterangan'],
            ]);
            $transaksiKas->nomor = app(Penomoran::class)->berikutnya('KM');
            $transaksiKas->jenis = JenisKas::Masuk;
            $transaksiKas->dicatat_oleh = $pengguna->id;
            $perubahan = AuditPerubahan::dariDirty($transaksiKas);
            $transaksiKas->save();

            activity()
                ->performedOn($transaksiKas)
                ->causedBy($pengguna)
                ->event('catat_kas_masuk')
                ->withProperties($perubahan)
                ->log("Mencatat kas masuk {$transaksiKas->nomor}");

            return $transaksiKas;
        });
    }
}
