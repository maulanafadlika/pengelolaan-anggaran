<?php

use App\Enums\Peran;
use App\Filament\Widgets\ArusKasChart;
use App\Filament\Widgets\RealisasiPerDivisiChart;
use App\Filament\Widgets\StatusPengajuanChart;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

function penggunaDenganPeran(Peran $peran): User
{
    $pengguna = User::factory()->create();
    $pengguna->assignRole($peran->value);

    return $pengguna;
}

it('FR-26 grafik keuangan di dashboard hanya tampil untuk CFO dan CEO', function (Peran $peran, bool $tampil) {
    $this->actingAs(penggunaDenganPeran($peran));

    expect(RealisasiPerDivisiChart::canView())->toBe($tampil)
        ->and(ArusKasChart::canView())->toBe($tampil);
})->with([
    [Peran::Cfo, true],
    [Peran::Ceo, true],
    [Peran::Staf, false],
    [Peran::KepalaDivisi, false],
    [Peran::AdminIt, false],
]);

it('FR-26 grafik status pengajuan disembunyikan dari Admin IT yang tidak boleh melihat data keuangan', function () {
    $this->actingAs(penggunaDenganPeran(Peran::AdminIt));
    expect(StatusPengajuanChart::canView())->toBeFalse();

    $this->actingAs(penggunaDenganPeran(Peran::Staf));
    expect(StatusPengajuanChart::canView())->toBeTrue();
});

it('FR-26 dashboard tampil tanpa error untuk setiap peran', function (Peran $peran) {
    $this->actingAs(penggunaDenganPeran($peran))->get('/')->assertSuccessful();
})->with(Peran::cases());

it('TA-01 dashboard merender komponen notifikasi database (lonceng)', function () {
    $this->actingAs(penggunaDenganPeran(Peran::Staf))
        ->get('/')
        ->assertSuccessful()
        ->assertSee('fi-topbar-database-notifications-btn', false);
});
