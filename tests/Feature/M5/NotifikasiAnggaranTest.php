<?php

use App\Actions\Anggaran\AjukanKeCeo;
use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Anggaran\KembalikanAnggaran;
use App\Actions\Anggaran\KembalikanRab;
use App\Actions\Anggaran\KirimRab;
use App\Actions\Anggaran\SetujuiRab;
use App\Actions\Anggaran\TetapkanAnggaran;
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

it('FR-32 notifikasi dikirim di setiap transisi status rab dan anggaran', function () {
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);
    $ceo = User::factory()->create();
    $ceo->assignRole(Peran::Ceo->value);
    $kadiv = User::factory()->create(['divisi_id' => $divisi->id]);
    $kadiv->assignRole(Peran::KepalaDivisi->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, (int) now()->format('Y'));
    expect($kadiv->fresh()->unreadNotifications()->count())->toBe(1);

    $anggaranDivisi = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisi->id)->first();
    PosAnggaran::create([
        'anggaran_divisi_id' => $anggaranDivisi->id,
        'kategori_pos_id' => $kategori->id,
        'uraian' => 'Pembelian ATK',
        'nominal' => 1_000_000,
    ]);

    $anggaranDivisi = (new KirimRab)->handle($kadiv, $anggaranDivisi);
    expect($cfo->fresh()->unreadNotifications()->count())->toBe(1);

    $anggaranDivisi = (new KembalikanRab)->handle($cfo, $anggaranDivisi, 'Perlu revisi uraian.');
    expect($kadiv->fresh()->unreadNotifications()->count())->toBe(2);

    $anggaranDivisi = (new KirimRab)->handle($kadiv, $anggaranDivisi->fresh());
    $anggaranDivisi = (new SetujuiRab)->handle($cfo, $anggaranDivisi->fresh());
    expect($kadiv->fresh()->unreadNotifications()->count())->toBe(3);

    $tahunAnggaran = (new AjukanKeCeo)->handle($cfo, $tahunAnggaran->fresh());
    expect($ceo->fresh()->unreadNotifications()->count())->toBe(1);

    (new KembalikanAnggaran)->handle($ceo, $tahunAnggaran->fresh(), 'Perlu dicek ulang totalnya.');
    expect($cfo->fresh()->unreadNotifications()->count())->toBe(3);

    $tahunAnggaran = (new AjukanKeCeo)->handle($cfo, $tahunAnggaran->fresh());
    (new TetapkanAnggaran)->handle($ceo, $tahunAnggaran->fresh());
    expect($cfo->fresh()->unreadNotifications()->count())->toBe(4);
});
