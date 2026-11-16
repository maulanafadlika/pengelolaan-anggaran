<?php

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\User;
use Illuminate\Database\QueryException;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

it('FR-04 admin it dapat membuat akun dengan satu peran dan satu divisi', function () {
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);

    $user = User::create([
        'name' => 'Staf Baru',
        'email' => 'staf.baru@bridgepro.test',
        'password' => 'password',
        'divisi_id' => $divisi->id,
        'is_active' => true,
    ]);
    $user->syncRoles([Peran::Staf->value]);

    expect($user->hasRole(Peran::Staf->value))->toBeTrue();
    expect($user->roles)->toHaveCount(1);
    expect($user->divisi_id)->toBe($divisi->id);
});

it('FR-04 email akun harus unik', function () {
    Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);

    User::factory()->create(['email' => 'duplikat@bridgepro.test']);

    expect(fn () => User::create([
        'name' => 'Lainnya',
        'email' => 'duplikat@bridgepro.test',
        'password' => 'password',
        'is_active' => true,
    ]))->toThrow(QueryException::class);
});

it('FR-04 akun nonaktif tetap menyimpan riwayatnya, tidak dihapus', function () {
    $user = User::factory()->create(['is_active' => true]);

    $user->update(['is_active' => false]);

    expect(User::find($user->id))->not->toBeNull();
    expect($user->refresh()->is_active)->toBeFalse();
});
