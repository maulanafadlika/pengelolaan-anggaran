<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Enums\StatusTahunAnggaran;
use App\Models\Divisi;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

it('FR-06 cfo dapat membuka periode anggaran baru dan membuat RAB draf tiap divisi aktif', function () {
    Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    Divisi::create(['kode' => 'MKT', 'nama' => 'Marketing']);
    Divisi::create(['kode' => 'NONAKTIF', 'nama' => 'Divisi Nonaktif', 'is_active' => false]);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, 2027);

    expect($tahunAnggaran->status)->toBe(StatusTahunAnggaran::Penyusunan);
    expect($tahunAnggaran->anggaranDivisi()->count())->toBe(2);
    expect($tahunAnggaran->anggaranDivisi()->first()->status)->toBe(StatusRab::Draf);
});

it('FR-06 hanya boleh ada satu periode berstatus Penyusunan', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    (new BukaPeriode)->handle($cfo, 2027);

    expect(fn () => (new BukaPeriode)->handle($cfo, 2028))
        ->toThrow(ValidationException::class);
});

it('FR-06 tahun yang sama tidak boleh dibuka dua kali', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, 2027);
    $tahunAnggaran->status = StatusTahunAnggaran::Aktif;
    $tahunAnggaran->save();

    expect(fn () => (new BukaPeriode)->handle($cfo, 2027))
        ->toThrow(ValidationException::class);
});

it('FR-06 selain cfo tidak dapat membuka periode anggaran', function () {
    $staf = User::factory()->create();
    $staf->assignRole(Peran::Staf->value);

    expect(fn () => (new BukaPeriode)->handle($staf, 2027))
        ->toThrow(AuthorizationException::class);
});
