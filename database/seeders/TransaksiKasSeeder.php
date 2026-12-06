<?php

namespace Database\Seeders;

use App\Actions\Kas\BuatTransaksiPembalik;
use App\Actions\Kas\CatatKasKeluar;
use App\Actions\Kas\CatatKasMasuk;
use App\Models\Divisi;
use App\Models\PosAnggaran;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Transaksi kas yang dicatat manual oleh CFO (di luar pencairan pengajuan, yang sudah
 * tercatat otomatis lewat CairkanPengajuan di PengajuanSeeder). Dijalankan terakhir
 * supaya sisa pos yang dipakai sudah memperhitungkan pencairan pengajuan.
 */
class TransaksiKasSeeder extends Seeder
{
    public function run(): void
    {
        $cfo = User::whereHas('roles', fn ($q) => $q->where('name', 'cfo'))->firstOrFail();

        (new CatatKasMasuk)->handle($cfo, [
            'nominal' => 50_000_000,
            'tanggal' => now()->subDays(60)->toDateString(),
            'keterangan' => 'Setoran modal kas kantor untuk operasional tahun berjalan.',
        ]);

        (new CatatKasMasuk)->handle($cfo, [
            'nominal' => 3_000_000,
            'tanggal' => now()->subDays(14)->toDateString(),
            'keterangan' => 'Pengembalian dana talangan dari rekanan vendor.',
        ]);

        $posTransportIt = $this->posAktif('IT', 'TRANSPORT');
        (new CatatKasKeluar)->handle($cfo, [
            'pos_anggaran_id' => $posTransportIt->id,
            'nominal' => 1_000_000,
            'tanggal' => now()->subDays(28)->toDateString(),
            'keterangan' => 'Langganan parkir bulanan kendaraan operasional IT.',
        ]);

        $posKonsumsiMkt = $this->posAktif('MKT', 'KONSUMSI');
        (new CatatKasKeluar)->handle($cfo, [
            'pos_anggaran_id' => $posKonsumsiMkt->id,
            'nominal' => 800_000,
            'tanggal' => now()->subDays(16)->toDateString(),
            'keterangan' => 'Pembelian galon dan kebutuhan konsumsi kantor bulanan.',
        ]);

        $posOperasionalOps = $this->posAktif('OPS', 'OPERASIONAL');
        $kasKeluarOps = (new CatatKasKeluar)->handle($cfo, [
            'pos_anggaran_id' => $posOperasionalOps->id,
            'nominal' => 2_000_000,
            'tanggal' => now()->subDays(9)->toDateString(),
            'keterangan' => 'Servis rutin genset cadangan kantor.',
        ]);

        // Contoh koreksi (FR-25): transaksi asli salah dibebankan ke pos Operasional,
        // seharusnya ke pos Transportasi — dibuat transaksi pembalik, bukan dihapus/diedit.
        (new BuatTransaksiPembalik)->handle(
            $cfo,
            $kasKeluarOps,
            'Salah pembebanan pos: seharusnya ke Transportasi, bukan Operasional. Dicatat ulang terpisah.',
        );

        (new CatatKasKeluar)->handle($cfo, [
            'pos_anggaran_id' => $this->posAktif('OPS', 'TRANSPORT')->id,
            'nominal' => 2_000_000,
            'tanggal' => now()->subDays(9)->toDateString(),
            'keterangan' => 'Servis rutin genset cadangan kantor (koreksi dari pos Operasional).',
        ]);
    }

    protected function posAktif(string $kodeDivisi, string $kodeKategori): PosAnggaran
    {
        $divisiId = Divisi::where('kode', $kodeDivisi)->value('id');

        return PosAnggaran::query()
            ->whereHas('anggaranDivisi', fn ($q) => $q->where('divisi_id', $divisiId)
                ->whereHas('tahunAnggaran', fn ($qq) => $qq->where('status', 'aktif')))
            ->whereHas('kategoriPos', fn ($q) => $q->where('kode', $kodeKategori))
            ->firstOrFail();
    }
}
