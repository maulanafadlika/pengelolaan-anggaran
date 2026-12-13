<?php

namespace App\Actions\Pengajuan;

use App\Enums\JenisPengajuan;
use App\Enums\Peran;
use App\Enums\StatusPengajuan;
use App\Enums\StatusTahunAnggaran;
use App\Models\BuktiNota;
use App\Models\Pengajuan as PengajuanModel;
use App\Models\PosAnggaran;
use App\Models\User;
use App\Services\AuditPerubahan;
use App\Services\NotifikasiStatus;
use App\Services\Penomoran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AjukanPengajuan
{
    protected const MIME_DIIZINKAN = ['image/jpeg', 'image/png', 'application/pdf'];

    protected const MAKS_UKURAN_FILE = 5 * 1024 * 1024;

    protected const MAKS_JUMLAH_FILE = 5;

    public function handle(User $pengguna, array $data, array $buktiNota = []): PengajuanModel
    {
        Gate::forUser($pengguna)->authorize('create', PengajuanModel::class);

        $jenis = JenisPengajuan::from($data['jenis']);

        $this->validasiDasar($data, $jenis, $buktiNota);

        return DB::transaction(function () use ($pengguna, $data, $jenis, $buktiNota) {
            $posAnggaran = PosAnggaran::whereKey($data['pos_anggaran_id'])->lockForUpdate()->firstOrFail();

            $this->pastikanPosValidUntukPengguna($pengguna, $posAnggaran);

            $pengajuan = new PengajuanModel([
                'user_id' => $pengguna->id,
                'divisi_id' => $pengguna->divisi_id,
                'pos_anggaran_id' => $posAnggaran->id,
                'jenis' => $jenis->value,
                'nominal' => $data['nominal'],
                'tanggal_transaksi' => $data['tanggal_transaksi'],
                'keterangan' => $data['keterangan'],
            ]);
            $pengajuan->nomor = app(Penomoran::class)->berikutnya('PGJ');
            $pengajuan->status = $pengguna->hasRole(Peran::KepalaDivisi->value)
                ? StatusPengajuan::MenungguCfo
                : StatusPengajuan::MenungguKadiv;
            $perubahan = AuditPerubahan::dariDirty($pengajuan);
            $pengajuan->save();

            foreach ($buktiNota as $nota) {
                BuktiNota::create([
                    'pengajuan_id' => $pengajuan->id,
                    'path' => $nota['path'],
                    'nama_asli' => $nota['nama_asli'],
                    'mime' => $nota['mime'],
                    'ukuran' => $nota['ukuran'],
                ]);
            }

            activity()
                ->performedOn($pengajuan)
                ->causedBy($pengguna)
                ->event('ajukan_pengajuan')
                ->withProperties($perubahan)
                ->log("Mengajukan {$jenis->value} nomor {$pengajuan->nomor}");

            $notifikasi = app(NotifikasiStatus::class);
            $judul = "Pengajuan {$pengajuan->nomor} menunggu persetujuan Anda";

            if ($pengajuan->status === StatusPengajuan::MenungguCfo) {
                $notifikasi->kePeran(Peran::Cfo->value, $judul);
            } else {
                $notifikasi->kePeranDiDivisi(Peran::KepalaDivisi->value, $pengajuan->divisi_id, $judul);
            }

            return $pengajuan;
        });
    }

    protected function validasiDasar(array $data, JenisPengajuan $jenis, array $buktiNota): void
    {
        $errors = [];

        if (($data['nominal'] ?? 0) <= 0) {
            $errors['nominal'] = 'Nominal harus lebih dari 0.';
        }

        $panjangKeterangan = mb_strlen((string) ($data['keterangan'] ?? ''));
        if ($panjangKeterangan < 10 || $panjangKeterangan > 500) {
            $errors['keterangan'] = 'Keterangan harus 10–500 karakter.';
        }

        if ($jenis === JenisPengajuan::Reimburse) {
            if (count($buktiNota) === 0) {
                $errors['bukti_nota'] = 'Bukti nota wajib diunggah untuk reimburse.';
            }

            if (now()->toDateString() < (string) $data['tanggal_transaksi']) {
                $errors['tanggal_transaksi'] = 'Tanggal reimburse tidak boleh di masa depan.';
            }
        }

        if (count($buktiNota) > self::MAKS_JUMLAH_FILE) {
            $errors['bukti_nota'] = 'Maksimal 5 file bukti nota.';
        }

        foreach ($buktiNota as $nota) {
            if (! in_array($nota['mime'], self::MIME_DIIZINKAN, true)) {
                $errors['bukti_nota'] = 'Bukti nota harus berformat JPG, PNG, atau PDF.';
            }

            if ($nota['ukuran'] > self::MAKS_UKURAN_FILE) {
                $errors['bukti_nota'] = 'Ukuran bukti nota maksimal 5 MB per file.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    protected function pastikanPosValidUntukPengguna(User $pengguna, PosAnggaran $posAnggaran): void
    {
        $anggaranDivisi = $posAnggaran->anggaranDivisi()->with('tahunAnggaran')->firstOrFail();

        if ($anggaranDivisi->divisi_id !== $pengguna->divisi_id) {
            throw ValidationException::withMessages([
                'pos_anggaran_id' => 'Pos anggaran harus milik divisi Anda.',
            ]);
        }

        if ($anggaranDivisi->tahunAnggaran->status !== StatusTahunAnggaran::Aktif) {
            throw ValidationException::withMessages([
                'pos_anggaran_id' => 'Anggaran tahun berjalan belum ditetapkan.',
            ]);
        }
    }
}
