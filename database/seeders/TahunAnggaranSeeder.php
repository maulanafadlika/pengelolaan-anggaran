<?php

namespace Database\Seeders;

use App\Actions\Anggaran\AjukanKeCeo;
use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Anggaran\KembalikanRab;
use App\Actions\Anggaran\KirimRab;
use App\Actions\Anggaran\SetujuiRab;
use App\Actions\Anggaran\TetapkanAnggaran;
use App\Actions\Anggaran\TutupTahun;
use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Models\AnggaranDivisi;
use App\Models\Divisi;
use App\Models\KategoriPos;
use App\Models\PosAnggaran;
use App\Models\TahunAnggaran;
use App\Models\User;
use Database\Seeders\Support\SkenarioPengajuan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Tiga tahun anggaran berurutan untuk mencoba seluruh siklus M2 sekaligus:
 * - 2025: dibuka, disetujui, ditetapkan Aktif, diisi Pengajuan (semua selesai, tanpa
 *   yang menggantung), lalu ditutup jadi Selesai — contoh tahun historis/arsip.
 * - 2026: sama sampai Aktif, diisi Pengajuan lintas status (ada yang menggantung) —
 *   contoh tahun yang sedang berjalan sekarang.
 * - 2027: dibuka saja, RAB 3 divisi sengaja dibiarkan di tahap berbeda (Draf, Dikirim,
 *   Dikembalikan) — contoh siklus penyusunan RAB yang masih berjalan.
 */
class TahunAnggaranSeeder extends Seeder
{
    protected const POS_PER_DIVISI = [
        'IT' => [
            ['ATK', 'Alat tulis dan kebutuhan kantor', 10_000_000],
            ['TRANSPORT', 'Transportasi kunjungan dan audit vendor', 8_000_000],
            ['KONSUMSI', 'Konsumsi rapat dan lembur tim IT', 6_000_000],
            ['OPERASIONAL', 'Lisensi software dan perawatan perangkat', 15_000_000],
        ],
        'MKT' => [
            ['ATK', 'Alat tulis dan kebutuhan kantor', 6_000_000],
            ['TRANSPORT', 'Transportasi survei dan kunjungan klien', 12_000_000],
            ['KONSUMSI', 'Konsumsi rapat tim marketing', 10_000_000],
            ['PERJALANAN', 'Perjalanan dinas pameran dan klien luar kota', 20_000_000],
        ],
        'OPS' => [
            ['ATK', 'Alat tulis dan kebutuhan kantor', 5_000_000],
            ['TRANSPORT', 'Sewa kendaraan operasional', 10_000_000],
            ['KONSUMSI', 'Konsumsi briefing mingguan', 7_000_000],
            ['OPERASIONAL', 'Perawatan gedung dan peralatan', 25_000_000],
        ],
    ];

    protected const POS_PENYUSUNAN = [
        'IT' => [
            ['ATK', 'Alat tulis dan kebutuhan kantor', 10_000_000],
            ['TRANSPORT', 'Transportasi kunjungan dan audit vendor', 9_000_000],
            ['OPERASIONAL', 'Lisensi software dan perawatan perangkat', 16_000_000],
        ],
        'MKT' => [
            ['ATK', 'Alat tulis dan kebutuhan kantor', 7_000_000],
            ['TRANSPORT', 'Transportasi survei dan kunjungan klien', 13_000_000],
            ['PERJALANAN', 'Perjalanan dinas pameran dan klien luar kota', 22_000_000],
        ],
        'OPS' => [
            ['ATK', 'Alat tulis dan kebutuhan kantor', 5_000_000],
            ['OPERASIONAL', 'Perawatan gedung dan peralatan', 28_000_000],
            ['KONSUMSI', 'Konsumsi briefing mingguan', 8_000_000],
        ],
    ];

    public function run(): void
    {
        $cfo = User::whereHas('roles', fn ($q) => $q->where('name', Peran::Cfo->value))->firstOrFail();
        $ceo = User::whereHas('roles', fn ($q) => $q->where('name', Peran::Ceo->value))->firstOrFail();

        // 2025: dibuka → disetujui semua → ditetapkan Aktif → diisi pengajuan yang
        // semuanya tuntas → ditutup jadi Selesai (contoh tahun historis/arsip).
        $tahun2025 = $this->bukaDanSetujuiSemuaRab($cfo, 2025, self::POS_PER_DIVISI);
        $tahun2025 = (new AjukanKeCeo)->handle($cfo, $tahun2025->fresh());
        (new TetapkanAnggaran)->handle($ceo, $tahun2025);
        // Tanggal_transaksi "hari ke-0" dipatok ke dalam tahun 2025 sendiri (TA-09),
        // bukan hari ini — supaya pengajuan tahun historis ini benar bertanggal 2025.
        (new PengajuanSeeder)->jalankan(SkenarioPengajuan::selesaiSaja(), Carbon::create(2025, 12, 1));
        (new TutupTahun)->handle($ceo, $tahun2025->fresh());

        // 2026: sama sampai Aktif, dibiarkan Aktif (tahun yang sedang berjalan),
        // diisi pengajuan lintas status (ada yang masih menggantung, disengaja).
        $tahun2026 = $this->bukaDanSetujuiSemuaRab($cfo, 2026, self::POS_PER_DIVISI);
        $tahun2026 = (new AjukanKeCeo)->handle($cfo, $tahun2026->fresh());
        (new TetapkanAnggaran)->handle($ceo, $tahun2026);
        (new PengajuanSeeder)->jalankan(SkenarioPengajuan::lengkap());

        // 2027: RAB 3 divisi sengaja dibiarkan di tahap berbeda, tahun tetap Penyusunan.
        $this->bukaPeriodeDenganRabCampuran($cfo, 2027);
    }

    protected function bukaDanSetujuiSemuaRab(User $cfo, int $tahun, array $posPerDivisi): TahunAnggaran
    {
        $kategoriByKode = KategoriPos::pluck('id', 'kode');
        $tahunAnggaran = (new BukaPeriode)->handle($cfo, $tahun);

        $tahunAnggaran->anggaranDivisi()->get()->each(function (AnggaranDivisi $anggaranDivisi) use ($kategoriByKode, $posPerDivisi, $cfo) {
            $kodeDivisi = Divisi::whereKey($anggaranDivisi->divisi_id)->value('kode');

            foreach ($posPerDivisi[$kodeDivisi] ?? [] as [$kodeKategori, $uraian, $nominal]) {
                PosAnggaran::create([
                    'anggaran_divisi_id' => $anggaranDivisi->id,
                    'kategori_pos_id' => $kategoriByKode[$kodeKategori],
                    'uraian' => $uraian,
                    'nominal' => $nominal,
                ]);
            }

            $kadiv = User::where('divisi_id', $anggaranDivisi->divisi_id)
                ->whereHas('roles', fn ($q) => $q->where('name', Peran::KepalaDivisi->value))
                ->first();

            if ($kadiv) {
                (new KirimRab)->handle($kadiv, $anggaranDivisi);
            } else {
                $anggaranDivisi->status = StatusRab::Dikirim;
                $anggaranDivisi->save();
            }

            (new SetujuiRab)->handle($cfo, $anggaranDivisi->fresh());
        });

        return $tahunAnggaran->fresh();
    }

    protected function bukaPeriodeDenganRabCampuran(User $cfo, int $tahun): void
    {
        $kategoriByKode = KategoriPos::pluck('id', 'kode');
        $tahunAnggaran = (new BukaPeriode)->handle($cfo, $tahun);

        $tahunAnggaran->anggaranDivisi()->get()->each(function (AnggaranDivisi $anggaranDivisi) use ($kategoriByKode) {
            $kodeDivisi = Divisi::whereKey($anggaranDivisi->divisi_id)->value('kode');

            foreach (self::POS_PENYUSUNAN[$kodeDivisi] ?? [] as [$kodeKategori, $uraian, $nominal]) {
                PosAnggaran::create([
                    'anggaran_divisi_id' => $anggaranDivisi->id,
                    'kategori_pos_id' => $kategoriByKode[$kodeKategori],
                    'uraian' => $uraian,
                    'nominal' => $nominal,
                ]);
            }

            $kadiv = User::where('divisi_id', $anggaranDivisi->divisi_id)
                ->whereHas('roles', fn ($q) => $q->where('name', Peran::KepalaDivisi->value))
                ->first();

            // IT: dibiarkan Draf (belum dikirim). MKT: dikirim, menunggu telaah CFO.
            // OPS: dikirim lalu dikembalikan CFO dengan catatan, supaya riwayat revisi terisi.
            match ($kodeDivisi) {
                'MKT' => (new KirimRab)->handle($kadiv, $anggaranDivisi),
                'OPS' => $this->kirimLaluKembalikan($kadiv, $anggaranDivisi),
                default => null,
            };
        });
    }

    protected function kirimLaluKembalikan(User $kadiv, AnggaranDivisi $anggaranDivisi): void
    {
        $cfo = User::whereHas('roles', fn ($q) => $q->where('name', Peran::Cfo->value))->firstOrFail();

        (new KirimRab)->handle($kadiv, $anggaranDivisi);
        (new KembalikanRab)->handle($cfo, $anggaranDivisi->fresh(), 'Nominal pos Operasional terlalu besar dibanding realisasi tahun lalu, mohon dirinci ulang per kebutuhan.');
    }
}
