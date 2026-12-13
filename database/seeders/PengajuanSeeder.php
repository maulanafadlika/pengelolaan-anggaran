<?php

namespace Database\Seeders;

use App\Actions\Pengajuan\AjukanPengajuan;
use App\Actions\Pengajuan\BatalkanPengajuan;
use App\Actions\Pengajuan\CairkanPengajuan;
use App\Actions\Pengajuan\SetujuiPengajuan;
use App\Actions\Pengajuan\TolakPengajuan;
use App\Enums\JenisPengajuan;
use App\Models\PosAnggaran;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Helper (bukan Seeder yang didaftarkan ke DatabaseSeeder) untuk membuat Pengajuan lintas
 * status/jenis/divisi lewat Action yang sama seperti dipakai aplikasi — supaya nomor, audit
 * log, notifikasi, dan realisasi pos tetap konsisten. Dipanggil langsung oleh
 * TahunAnggaranSeeder, sekali per tahun anggaran yang sedang Aktif (lihat
 * `Support\SkenarioPengajuan` untuk data skenarionya), karena pos hanya bisa menerima
 * pengajuan baru selama tahunnya Aktif.
 */
class PengajuanSeeder
{
    protected array $pengguna = [];

    /** @var array<string, PosAnggaran> kunci "KODE_DIVISI:KODE_KATEGORI" */
    protected array $posAktif = [];

    protected Carbon $tanggalAcuan;

    /**
     * @param  array<int, array<string, mixed>>  $skenario
     * @param  Carbon|null  $tanggalAcuan  Patokan "hari ke-0" untuk kolom `hari` tiap
     *                                     baris skenario. Default hari ini — dipakai
     *                                     untuk tahun yang sedang Aktif/berjalan.
     *                                     Untuk tahun historis (sudah Selesai), beri
     *                                     tanggal di DALAM tahun itu sendiri (TA-09),
     *                                     bukan hari ini, supaya tanggal_transaksi yang
     *                                     dihasilkan tidak jatuh di tahun yang salah.
     */
    public function jalankan(array $skenario, ?Carbon $tanggalAcuan = null): void
    {
        $this->tanggalAcuan = $tanggalAcuan ?? now();

        $this->muatPengguna();
        $this->muatPosAktif();

        foreach ($skenario as $baris) {
            $this->jalankanSkenario($baris);
        }
    }

    protected function muatPengguna(): void
    {
        foreach (User::with('roles')->get() as $user) {
            $peran = $user->roles->first()?->name;
            $kode = match (true) {
                $peran === 'cfo' => 'cfo',
                $peran === 'ceo' => 'ceo',
                $user->email === 'staf@bridgepro.test' => 'staf_it',
                $user->email === 'kadiv@bridgepro.test' => 'kadiv_it',
                $user->email === 'staf.mkt@bridgepro.test' => 'staf_mkt',
                $user->email === 'kadiv.mkt@bridgepro.test' => 'kadiv_mkt',
                $user->email === 'staf.ops@bridgepro.test' => 'staf_ops',
                $user->email === 'kadiv.ops@bridgepro.test' => 'kadiv_ops',
                default => null,
            };

            if ($kode) {
                $this->pengguna[$kode] = $user;
            }
        }
    }

    protected function muatPosAktif(): void
    {
        $this->posAktif = [];

        $pos = PosAnggaran::query()
            ->with(['anggaranDivisi.divisi', 'kategoriPos'])
            ->whereHas('anggaranDivisi.tahunAnggaran', fn ($q) => $q->where('status', 'aktif'))
            ->get();

        foreach ($pos as $item) {
            $kunci = $item->anggaranDivisi->divisi->kode.':'.$item->kategoriPos->kode;
            $this->posAktif[$kunci] = $item;
        }
    }

    protected function jalankanSkenario(array $baris): void
    {
        $pengaju = $this->pengguna[$baris['peran'] === 'kadiv' ? 'kadiv_'.mb_strtolower($baris['divisi']) : 'staf_'.mb_strtolower($baris['divisi'])];
        $kadiv = $this->pengguna['kadiv_'.mb_strtolower($baris['divisi'])];
        $cfo = $this->pengguna['cfo'];
        $pos = $this->posAktif[$baris['divisi'].':'.$baris['kategori']];

        $jenis = JenisPengajuan::from($baris['jenis']);
        $buktiNota = $jenis === JenisPengajuan::Reimburse
            ? $this->buatBuktiNotaDummy($baris['keterangan'], $baris['jumlahNota'] ?? 1)
            : [];

        $data = [
            'jenis' => $baris['jenis'],
            'pos_anggaran_id' => $pos->id,
            'nominal' => $baris['nominal'],
            'tanggal_transaksi' => $this->tanggalAcuan->copy()->addDays($baris['hari'])->toDateString(),
            'keterangan' => $baris['keterangan'],
        ];

        $pengajuan = (new AjukanPengajuan)->handle($pengaju, $data, $buktiNota);

        match ($baris['hasil']) {
            'dicairkan' => $this->sampaiDicairkan($pengajuan, $pengaju, $kadiv, $cfo),
            'menunggu_cfo' => $this->sampaiMenungguCfo($pengajuan, $pengaju, $kadiv),
            'menunggu_kadiv' => null,
            'ditolak' => $this->sampaiDitolak($pengajuan, $kadiv, $cfo, $baris['tahapTolak'], $baris['alasan']),
            'dibatalkan' => (new BatalkanPengajuan)->handle($pengaju, $pengajuan),
            default => null,
        };
    }

    protected function sampaiMenungguCfo($pengajuan, User $pengaju, User $kadiv): void
    {
        if ($pengaju->is($kadiv)) {
            return; // pengajuan Kadiv sudah langsung Menunggu CFO
        }

        (new SetujuiPengajuan)->handle($kadiv, $pengajuan->fresh());
    }

    protected function sampaiDicairkan($pengajuan, User $pengaju, User $kadiv, User $cfo): void
    {
        $this->sampaiMenungguCfo($pengajuan, $pengaju, $kadiv);
        (new CairkanPengajuan)->handle($cfo, $pengajuan->fresh());
    }

    protected function sampaiDitolak($pengajuan, User $kadiv, User $cfo, string $tahap, string $alasan): void
    {
        if ($tahap === 'cfo') {
            (new SetujuiPengajuan)->handle($kadiv, $pengajuan->fresh());
            (new TolakPengajuan)->handle($cfo, $pengajuan->fresh(), $alasan);

            return;
        }

        (new TolakPengajuan)->handle($kadiv, $pengajuan->fresh(), $alasan);
    }

    /** @return array<int, array{path: string, nama_asli: string, mime: string, ukuran: int}> */
    protected function buatBuktiNotaDummy(string $keterangan, int $jumlah = 1): array
    {
        $hasil = [];

        for ($i = 1; $i <= $jumlah; $i++) {
            $gambar = imagecreatetruecolor(500, 350);
            $putih = imagecolorallocate($gambar, 255, 255, 255);
            $abu = imagecolorallocate($gambar, 229, 231, 235);
            $navy = imagecolorallocate($gambar, 3, 48, 119);
            $teks = imagecolorallocate($gambar, 55, 65, 81);

            imagefill($gambar, 0, 0, $putih);
            imagerectangle($gambar, 0, 0, 499, 349, $abu);
            imagestring($gambar, 5, 20, 20, 'BUKTI NOTA (DATA UJI)', $navy);
            imagestring($gambar, 3, 20, 60, 'Dokumen ini dibuat otomatis oleh seeder,', $teks);
            imagestring($gambar, 3, 20, 80, 'bukan nota transaksi asli.', $teks);

            foreach (explode("\n", wordwrap($keterangan, 55, "\n", true)) as $nomorBaris => $baris) {
                imagestring($gambar, 2, 20, 120 + ($nomorBaris * 18), $baris, $teks);
            }

            ob_start();
            imagejpeg($gambar, null, 80);
            $isi = ob_get_clean();
            imagedestroy($gambar);

            $path = 'bukti-nota/'.Str::random(40).'.jpg';
            Storage::disk('local')->put($path, $isi);

            $hasil[] = [
                'path' => $path,
                'nama_asli' => "nota-dummy-{$i}.jpg",
                'mime' => 'image/jpeg',
                'ukuran' => strlen($isi),
            ];
        }

        return $hasil;
    }
}
