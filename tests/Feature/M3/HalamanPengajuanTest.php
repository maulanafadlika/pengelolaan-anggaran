<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Pengajuan\AjukanPengajuan;
use App\Enums\JenisPengajuan;
use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Enums\StatusTahunAnggaran;
use App\Models\AnggaranDivisi;
use App\Models\Divisi;
use App\Models\KategoriPos;
use App\Models\PosAnggaran;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

it('staf dapat membuka halaman daftar dan form pengajuan baru', function () {
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $staf = User::factory()->create(['divisi_id' => $divisi->id]);
    $staf->assignRole(Peran::Staf->value);

    $this->actingAs($staf)->get('/pengajuans')->assertOk();
    $this->actingAs($staf)->get('/pengajuans/create')->assertOk();
});

it('staf dapat membuka halaman detail pengajuan miliknya, tapi tidak milik orang lain', function () {
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, (int) now()->format('Y'));
    $anggaranDivisi = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisi->id)->first();
    AnggaranDivisi::whereKey($anggaranDivisi->id)->update(['status' => StatusRab::Disetujui->value]);
    $tahunAnggaran->status = StatusTahunAnggaran::Aktif;
    $tahunAnggaran->save();

    $posAnggaran = PosAnggaran::create([
        'anggaran_divisi_id' => $anggaranDivisi->id,
        'kategori_pos_id' => $kategori->id,
        'uraian' => 'Pembelian ATK',
        'nominal' => 1_000_000,
    ]);

    $staf = User::factory()->create(['divisi_id' => $divisi->id]);
    $staf->assignRole(Peran::Staf->value);

    $stafLain = User::factory()->create(['divisi_id' => $divisi->id]);
    $stafLain->assignRole(Peran::Staf->value);

    $pengajuan = (new AjukanPengajuan)->handle($staf, [
        'pos_anggaran_id' => $posAnggaran->id,
        'jenis' => JenisPengajuan::PermintaanDana->value,
        'nominal' => 100_000,
        'tanggal_transaksi' => now()->toDateString(),
        'keterangan' => 'Dana operasional pembelian ATK',
    ], []);

    $this->actingAs($staf)->get("/pengajuans/{$pengajuan->id}")->assertOk();
    $this->actingAs($stafLain)->get("/pengajuans/{$pengajuan->id}")->assertNotFound();
});

it('admin it tidak dapat mengakses halaman pengajuan', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Peran::AdminIt->value);

    $this->actingAs($admin)->get('/pengajuans')->assertForbidden();
});
