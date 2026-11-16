<?php

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\KategoriPos;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

function buatPengguna(Peran $peran): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($peran->value);

    return $user;
}

it('FR-03 admin_it dapat melihat data master akun, divisi, dan kategori pos', function () {
    $admin = buatPengguna(Peran::AdminIt);

    expect($admin->can('viewAny', User::class))->toBeTrue();
    expect($admin->can('viewAny', Divisi::class))->toBeTrue();
    expect($admin->can('viewAny', KategoriPos::class))->toBeTrue();
    expect($admin->can('create', Divisi::class))->toBeTrue();
});

it('FR-03 cfo hanya dapat melihat data master, tidak dapat mengubah', function () {
    $cfo = buatPengguna(Peran::Cfo);
    $divisi = Divisi::create(['kode' => 'TST', 'nama' => 'Divisi Tes']);

    expect($cfo->can('viewAny', Divisi::class))->toBeTrue();
    expect($cfo->can('create', Divisi::class))->toBeFalse();
    expect($cfo->can('update', $divisi))->toBeFalse();
});

it('FR-03 staf tidak dapat mengakses data master', function () {
    $staf = buatPengguna(Peran::Staf);

    expect($staf->can('viewAny', User::class))->toBeFalse();
    expect($staf->can('viewAny', Divisi::class))->toBeFalse();
    expect($staf->can('viewAny', KategoriPos::class))->toBeFalse();
});

it('FR-03 akun tidak dapat dihapus oleh siapa pun', function () {
    $admin = buatPengguna(Peran::AdminIt);
    $target = User::factory()->create();

    expect($admin->can('delete', $target))->toBeFalse();
});
