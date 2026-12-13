<?php

use App\Models\Pengajuan;
use App\Models\TransaksiKas;
use Database\Seeders\DivisiSeeder;
use Database\Seeders\KategoriPosSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TahunAnggaranSeeder;
use Database\Seeders\TransaksiKasSeeder;
use Database\Seeders\UserSeeder;

/**
 * TA-09: setelah data uji dibuat lewat seeder sungguhan, pengajuan dan transaksi kas
 * yang terikat ke sebuah pos harus bertanggal di tahun anggaran pos itu. Memanggil
 * seeder langsung (bukan lewat DatabaseSeeder) karena DatabaseSeeder sengaja berhenti
 * di lingkungan testing (pengaman production dari perbaikan TA-01).
 */
it('TA-09 setelah seeding, tanggal pengajuan dan kas manual sesuai tahun anggarannya', function () {
    (new RoleSeeder)->run();
    (new DivisiSeeder)->run();
    (new KategoriPosSeeder)->run();
    (new UserSeeder)->run();
    (new TahunAnggaranSeeder)->run();
    (new TransaksiKasSeeder)->run();

    $pengajuanSalahTahun = Pengajuan::with('posAnggaran.anggaranDivisi.tahunAnggaran')
        ->get()
        ->reject(fn (Pengajuan $p) => $p->tanggal_transaksi->year === $p->posAnggaran->anggaranDivisi->tahunAnggaran->tahun);
    expect($pengajuanSalahTahun)->toBeEmpty();

    // Hanya kas keluar yang dicatat manual (bukan dari pencairan pengajuan atau
    // transaksi pembalik) yang dicek — keduanya memang selalu bertanggal "hari
    // dicatat" (lihat laporan Bagian A.2), bukan tahun anggaran pos yang dikoreksi.
    $kasManualSalahTahun = TransaksiKas::with('posAnggaran.anggaranDivisi.tahunAnggaran')
        ->whereNull('pengajuan_id')
        ->whereNull('pembalik_dari_id')
        ->whereNotNull('pos_anggaran_id')
        ->get()
        ->reject(fn (TransaksiKas $k) => $k->tanggal->year === $k->posAnggaran->anggaranDivisi->tahunAnggaran->tahun);
    expect($kasManualSalahTahun)->toBeEmpty();
});
