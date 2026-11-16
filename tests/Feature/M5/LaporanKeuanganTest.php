<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Enums\Peran;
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

it('FR-27 cfo dapat membuka halaman laporan keuangan', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $this->actingAs($cfo)->get('/laporan-keuangan')->assertOk();
});

it('FR-28 ceo dapat melihat laporan keuangan', function () {
    $ceo = User::factory()->create();
    $ceo->assignRole(Peran::Ceo->value);

    $this->actingAs($ceo)->get('/laporan-keuangan')->assertOk();
});

it('FR-28 cfo dapat mengunduh laporan realisasi dalam format pdf', function () {
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, (int) now()->format('Y'));
    $anggaranDivisi = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisi->id)->first();

    PosAnggaran::create([
        'anggaran_divisi_id' => $anggaranDivisi->id,
        'kategori_pos_id' => $kategori->id,
        'uraian' => 'Pembelian ATK',
        'nominal' => 1_000_000,
    ]);

    $this->actingAs($cfo)
        ->get('/laporan/pdf?tahun_anggaran_id='.$tahunAnggaran->id)
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

it('staf dan kadiv tidak dapat mengakses laporan keuangan', function () {
    $staf = User::factory()->create();
    $staf->assignRole(Peran::Staf->value);

    $this->actingAs($staf)->get('/laporan-keuangan')->assertForbidden();
    $this->actingAs($staf)->get('/laporan/pdf')->assertForbidden();
});
