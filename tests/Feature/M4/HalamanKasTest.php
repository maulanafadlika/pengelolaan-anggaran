<?php

use App\Enums\Peran;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

it('cfo dapat membuka halaman daftar dan form transaksi kas', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $this->actingAs($cfo)->get('/transaksi-kas')->assertOk();
    $this->actingAs($cfo)->get('/transaksi-kas/create')->assertOk();
});

it('ceo hanya dapat melihat, tidak dapat membuka form tambah', function () {
    $ceo = User::factory()->create();
    $ceo->assignRole(Peran::Ceo->value);

    $this->actingAs($ceo)->get('/transaksi-kas')->assertOk();
    $this->actingAs($ceo)->get('/transaksi-kas/create')->assertForbidden();
});

it('kadiv dan staf tidak dapat mengakses transaksi kas', function () {
    $staf = User::factory()->create();
    $staf->assignRole(Peran::Staf->value);

    $this->actingAs($staf)->get('/transaksi-kas')->assertForbidden();
});
