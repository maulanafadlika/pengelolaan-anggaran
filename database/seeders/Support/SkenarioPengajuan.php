<?php

namespace Database\Seeders\Support;

/**
 * Data skenario Pengajuan untuk PengajuanSeeder, dipisah dari logikanya supaya kedua
 * file tetap di bawah batas 300 baris. `lengkap()` dipakai untuk tahun yang sedang
 * Aktif/berjalan (ada status menggantung); `selesaiSaja()` untuk tahun historis yang
 * akan ditutup (tanpa status menggantung, supaya TutupTahun tidak ditolak).
 */
class SkenarioPengajuan
{
    /** @return array<int, array<string, mixed>> */
    public static function lengkap(): array
    {
        return [
            // Dicairkan — mengisi realisasi, memicu transaksi kas keluar otomatis.
            ['divisi' => 'IT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'ATK', 'nominal' => 2_000_000, 'hari' => -45, 'keterangan' => 'Pembelian kertas dan tinta printer untuk kebutuhan operasional kantor.', 'hasil' => 'dicairkan'],
            ['divisi' => 'IT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'ATK', 'nominal' => 3_500_000, 'hari' => -30, 'keterangan' => 'Pembelian alat tulis kantor bulanan untuk divisi IT.', 'hasil' => 'dicairkan', 'jumlahNota' => 2],
            ['divisi' => 'IT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'ATK', 'nominal' => 3_800_000, 'hari' => -10, 'keterangan' => 'Pembelian toner printer dan ATK tambahan akhir bulan.', 'hasil' => 'dicairkan'],
            ['divisi' => 'IT', 'peran' => 'kadiv', 'jenis' => 'permintaan_dana', 'kategori' => 'OPERASIONAL', 'nominal' => 5_000_000, 'hari' => -20, 'keterangan' => 'Perpanjangan lisensi software tahunan untuk tim IT.', 'hasil' => 'dicairkan'],
            ['divisi' => 'IT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'TRANSPORT', 'nominal' => 450_000, 'hari' => -15, 'keterangan' => 'Transportasi kunjungan ke kantor klien untuk instalasi sistem.', 'hasil' => 'dicairkan'],
            ['divisi' => 'MKT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'KONSUMSI', 'nominal' => 1_200_000, 'hari' => -25, 'keterangan' => 'Konsumsi rapat koordinasi tim marketing mingguan.', 'hasil' => 'dicairkan'],
            ['divisi' => 'MKT', 'peran' => 'kadiv', 'jenis' => 'permintaan_dana', 'kategori' => 'PERJALANAN', 'nominal' => 8_000_000, 'hari' => -40, 'keterangan' => 'Perjalanan dinas pameran produk di Surabaya.', 'hasil' => 'dicairkan'],
            ['divisi' => 'MKT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'TRANSPORT', 'nominal' => 350_000, 'hari' => -5, 'keterangan' => 'Transportasi survei lokasi calon klien baru.', 'hasil' => 'dicairkan'],
            ['divisi' => 'OPS', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'OPERASIONAL', 'nominal' => 4_500_000, 'hari' => -35, 'keterangan' => 'Perbaikan pendingin ruangan server akibat kerusakan mendadak.', 'hasil' => 'dicairkan'],
            ['divisi' => 'OPS', 'peran' => 'kadiv', 'jenis' => 'permintaan_dana', 'kategori' => 'TRANSPORT', 'nominal' => 2_000_000, 'hari' => -12, 'keterangan' => 'Sewa kendaraan operasional untuk pengiriman dokumen antar cabang.', 'hasil' => 'dicairkan'],

            // Menunggu CFO — sudah disetujui Kadiv (atau diajukan langsung oleh Kadiv).
            ['divisi' => 'IT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'KONSUMSI', 'nominal' => 800_000, 'hari' => -3, 'keterangan' => 'Konsumsi lembur tim IT saat migrasi server akhir pekan.', 'hasil' => 'menunggu_cfo'],
            ['divisi' => 'MKT', 'peran' => 'staf', 'jenis' => 'permintaan_dana', 'kategori' => 'ATK', 'nominal' => 1_000_000, 'hari' => -2, 'keterangan' => 'Pembelian banner dan materi promosi untuk pameran.', 'hasil' => 'menunggu_cfo'],
            ['divisi' => 'OPS', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'ATK', 'nominal' => 600_000, 'hari' => -4, 'keterangan' => 'Pembelian alat kebersihan untuk ruang kerja operasional.', 'hasil' => 'menunggu_cfo'],
            ['divisi' => 'IT', 'peran' => 'kadiv', 'jenis' => 'reimburse', 'kategori' => 'TRANSPORT', 'nominal' => 500_000, 'hari' => -6, 'keterangan' => 'Transportasi audit vendor penyedia layanan cloud.', 'hasil' => 'menunggu_cfo'],
            ['divisi' => 'OPS', 'peran' => 'kadiv', 'jenis' => 'permintaan_dana', 'kategori' => 'OPERASIONAL', 'nominal' => 3_000_000, 'hari' => -1, 'keterangan' => 'Pengadaan spare part genset cadangan kantor.', 'hasil' => 'menunggu_cfo'],

            // Menunggu Kadiv — baru diajukan Staf, belum ada tindakan.
            ['divisi' => 'IT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'ATK', 'nominal' => 250_000, 'hari' => -1, 'keterangan' => 'Pembelian alat tulis tambahan untuk kebutuhan mendadak.', 'hasil' => 'menunggu_kadiv'],
            ['divisi' => 'MKT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'KONSUMSI', 'nominal' => 700_000, 'hari' => -2, 'keterangan' => 'Konsumsi pertemuan dengan calon klien di kantor.', 'hasil' => 'menunggu_kadiv'],
            ['divisi' => 'MKT', 'peran' => 'staf', 'jenis' => 'permintaan_dana', 'kategori' => 'TRANSPORT', 'nominal' => 900_000, 'hari' => 3, 'keterangan' => 'Dana transportasi tim untuk menghadiri event komunitas minggu depan.', 'hasil' => 'menunggu_kadiv'],
            ['divisi' => 'OPS', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'KONSUMSI', 'nominal' => 450_000, 'hari' => 0, 'keterangan' => 'Konsumsi briefing mingguan tim operasional hari ini.', 'hasil' => 'menunggu_kadiv'],
            ['divisi' => 'OPS', 'peran' => 'staf', 'jenis' => 'permintaan_dana', 'kategori' => 'ATK', 'nominal' => 300_000, 'hari' => 0, 'keterangan' => 'Pembelian ATK mendadak untuk kebutuhan laporan hari ini.', 'hasil' => 'menunggu_kadiv'],

            // Ditolak — satu di tahap Kadiv, satu di tahap CFO, satu lagi di tahap Kadiv.
            ['divisi' => 'IT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'TRANSPORT', 'nominal' => 2_000_000, 'hari' => -20, 'keterangan' => 'Transportasi keperluan pribadi yang keliru diajukan sebagai dinas kantor.', 'hasil' => 'ditolak', 'tahapTolak' => 'kadiv', 'alasan' => 'Bukan keperluan kantor, mohon diajukan ulang sesuai ketentuan.'],
            ['divisi' => 'MKT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'PERJALANAN', 'nominal' => 15_000_000, 'hari' => -18, 'keterangan' => 'Perjalanan dinas ke luar kota tanpa persetujuan awal dari atasan.', 'hasil' => 'ditolak', 'tahapTolak' => 'cfo', 'alasan' => 'Nominal melebihi kewajaran biaya perjalanan dinas, perlu rincian ulang.'],
            ['divisi' => 'OPS', 'peran' => 'staf', 'jenis' => 'permintaan_dana', 'kategori' => 'OPERASIONAL', 'nominal' => 10_000_000, 'hari' => -22, 'keterangan' => 'Pembelian peralatan baru yang belum direncanakan sebelumnya.', 'hasil' => 'ditolak', 'tahapTolak' => 'kadiv', 'alasan' => 'Belum termasuk rencana anggaran tahun ini.'],

            // Dibatalkan — hanya mungkin oleh pengaju sendiri selagi masih Menunggu Kadiv.
            ['divisi' => 'IT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'KONSUMSI', 'nominal' => 300_000, 'hari' => -8, 'keterangan' => 'Konsumsi acara internal yang akhirnya dibatalkan panitia.', 'hasil' => 'dibatalkan'],
            ['divisi' => 'MKT', 'peran' => 'staf', 'jenis' => 'permintaan_dana', 'kategori' => 'ATK', 'nominal' => 500_000, 'hari' => -7, 'keterangan' => 'Pembelian alat tulis untuk acara yang batal diadakan.', 'hasil' => 'dibatalkan'],
        ];
    }

    /**
     * Tanpa status menggantung (menunggu_kadiv/menunggu_cfo) sama sekali, supaya tahun
     * historis ini bisa langsung ditutup (TutupTahun) setelah semua skenario dijalankan.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function selesaiSaja(): array
    {
        return [
            ['divisi' => 'IT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'ATK', 'nominal' => 1_800_000, 'hari' => -300, 'keterangan' => 'Pembelian alat tulis kantor untuk kebutuhan tahun berjalan.', 'hasil' => 'dicairkan'],
            ['divisi' => 'IT', 'peran' => 'kadiv', 'jenis' => 'permintaan_dana', 'kategori' => 'OPERASIONAL', 'nominal' => 4_000_000, 'hari' => -250, 'keterangan' => 'Perpanjangan lisensi software tahunan untuk tim IT.', 'hasil' => 'dicairkan'],
            ['divisi' => 'IT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'TRANSPORT', 'nominal' => 600_000, 'hari' => -200, 'keterangan' => 'Transportasi kunjungan ke kantor klien untuk instalasi sistem.', 'hasil' => 'ditolak', 'tahapTolak' => 'kadiv', 'alasan' => 'Bukan keperluan kantor, mohon diajukan ulang sesuai ketentuan.'],
            ['divisi' => 'MKT', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'KONSUMSI', 'nominal' => 900_000, 'hari' => -280, 'keterangan' => 'Konsumsi rapat koordinasi tim marketing mingguan.', 'hasil' => 'dicairkan'],
            ['divisi' => 'MKT', 'peran' => 'kadiv', 'jenis' => 'permintaan_dana', 'kategori' => 'PERJALANAN', 'nominal' => 6_000_000, 'hari' => -220, 'keterangan' => 'Perjalanan dinas pameran produk di Surabaya.', 'hasil' => 'dicairkan'],
            ['divisi' => 'MKT', 'peran' => 'staf', 'jenis' => 'permintaan_dana', 'kategori' => 'ATK', 'nominal' => 1_200_000, 'hari' => -150, 'keterangan' => 'Pembelian banner dan materi promosi tahun berjalan.', 'hasil' => 'ditolak', 'tahapTolak' => 'cfo', 'alasan' => 'Anggaran promosi sudah terpakai untuk pos lain, ajukan di pos yang sesuai.'],
            ['divisi' => 'OPS', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'OPERASIONAL', 'nominal' => 3_200_000, 'hari' => -260, 'keterangan' => 'Perbaikan pendingin ruangan server akibat kerusakan mendadak.', 'hasil' => 'dicairkan'],
            ['divisi' => 'OPS', 'peran' => 'kadiv', 'jenis' => 'permintaan_dana', 'kategori' => 'TRANSPORT', 'nominal' => 1_500_000, 'hari' => -190, 'keterangan' => 'Sewa kendaraan operasional untuk pengiriman dokumen antar cabang.', 'hasil' => 'dicairkan'],
            ['divisi' => 'OPS', 'peran' => 'staf', 'jenis' => 'reimburse', 'kategori' => 'KONSUMSI', 'nominal' => 350_000, 'hari' => -100, 'keterangan' => 'Konsumsi acara internal yang akhirnya dibatalkan panitia.', 'hasil' => 'dibatalkan'],
            ['divisi' => 'IT', 'peran' => 'staf', 'jenis' => 'permintaan_dana', 'kategori' => 'KONSUMSI', 'nominal' => 500_000, 'hari' => -90, 'keterangan' => 'Konsumsi lembur tim IT yang batal dilaksanakan.', 'hasil' => 'dibatalkan'],
        ];
    }
}
