<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Enums\Peran;
use App\Models\Activity;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

it('FR-29 FR-30 aksi buka periode tercatat sebagai audit log append-only', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    (new BukaPeriode)->handle($cfo, (int) now()->format('Y'));

    $log = Activity::where('event', 'buka_periode')->first();

    expect($log)->not->toBeNull();
    expect($log->causer_id)->toBe($cfo->id);

    expect(fn () => $log->update(['description' => 'diubah']))
        ->toThrow(RuntimeException::class);

    expect(fn () => $log->delete())
        ->toThrow(RuntimeException::class);
});

it('FR-31 cfo dan admin it dapat membuka halaman audit log dengan filter', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $admin = User::factory()->create();
    $admin->assignRole(Peran::AdminIt->value);

    $this->actingAs($cfo)->get('/audit-log')->assertOk();
    $this->actingAs($admin)->get('/audit-log')->assertOk();
});

it('staf, kadiv, dan ceo tidak dapat membuka halaman audit log', function () {
    $staf = User::factory()->create();
    $staf->assignRole(Peran::Staf->value);

    $kadiv = User::factory()->create();
    $kadiv->assignRole(Peran::KepalaDivisi->value);

    $ceo = User::factory()->create();
    $ceo->assignRole(Peran::Ceo->value);

    $this->actingAs($staf)->get('/audit-log')->assertForbidden();
    $this->actingAs($kadiv)->get('/audit-log')->assertForbidden();
    $this->actingAs($ceo)->get('/audit-log')->assertForbidden();
});
