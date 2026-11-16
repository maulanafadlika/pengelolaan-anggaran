<?php

use App\Enums\Peran;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

it('FR-03 admin it dapat membuka halaman daftar divisi', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole(Peran::AdminIt->value);

    $this->actingAs($admin)
        ->get('/divisis')
        ->assertOk();
});

it('FR-03 staf tidak dapat membuka halaman daftar akun', function () {
    $staf = User::factory()->create(['is_active' => true]);
    $staf->assignRole(Peran::Staf->value);

    $this->actingAs($staf)
        ->get('/users')
        ->assertForbidden();
});
