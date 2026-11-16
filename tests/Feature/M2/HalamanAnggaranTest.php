<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

it('cfo dapat membuka halaman daftar periode anggaran', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $this->actingAs($cfo)->get('/tahun-anggarans')->assertOk();
});

it('kadiv dapat membuka halaman daftar rab dan halaman edit rab miliknya', function () {
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $kadiv = User::factory()->create(['divisi_id' => $divisi->id]);
    $kadiv->assignRole(Peran::KepalaDivisi->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, 2027);
    $anggaranDivisi = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisi->id)->first();

    $this->actingAs($kadiv)->get('/anggaran-divisis')->assertOk();
    $this->actingAs($kadiv)->get("/anggaran-divisis/{$anggaranDivisi->id}/edit")->assertOk();
});

it('staf tidak dapat membuka halaman anggaran', function () {
    $staf = User::factory()->create();
    $staf->assignRole(Peran::Staf->value);

    $this->actingAs($staf)->get('/tahun-anggarans')->assertForbidden();
    $this->actingAs($staf)->get('/anggaran-divisis')->assertForbidden();
});
