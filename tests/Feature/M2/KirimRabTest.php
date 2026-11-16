<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Anggaran\KirimRab;
use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Models\Divisi;
use App\Models\KategoriPos;
use App\Models\PosAnggaran;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

function siapkanRabDivisi(): array
{
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $kadiv = User::factory()->create(['divisi_id' => $divisi->id]);
    $kadiv->assignRole(Peran::KepalaDivisi->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, 2027);
    $anggaranDivisi = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisi->id)->first();

    return compact('divisi', 'kategori', 'cfo', 'kadiv', 'tahunAnggaran', 'anggaranDivisi');
}

it('FR-07 FR-08 kadiv dapat mengisi pos lalu mengirim rab yang berisi pos', function () {
    $data = siapkanRabDivisi();

    PosAnggaran::create([
        'anggaran_divisi_id' => $data['anggaranDivisi']->id,
        'kategori_pos_id' => $data['kategori']->id,
        'uraian' => 'Pembelian ATK triwulan 1',
        'nominal' => 1_000_000,
    ]);

    $hasil = (new KirimRab)->handle($data['kadiv'], $data['anggaranDivisi']);

    expect($hasil->status)->toBe(StatusRab::Dikirim);
});

it('FR-08 rab kosong tidak dapat dikirim', function () {
    $data = siapkanRabDivisi();

    expect(fn () => (new KirimRab)->handle($data['kadiv'], $data['anggaranDivisi']))
        ->toThrow(ValidationException::class);
});

it('FR-08 rab yang sudah dikirim tidak dapat dikirim ulang', function () {
    $data = siapkanRabDivisi();

    PosAnggaran::create([
        'anggaran_divisi_id' => $data['anggaranDivisi']->id,
        'kategori_pos_id' => $data['kategori']->id,
        'uraian' => 'Pembelian ATK',
        'nominal' => 1_000_000,
    ]);

    (new KirimRab)->handle($data['kadiv'], $data['anggaranDivisi']);

    expect(fn () => (new KirimRab)->handle($data['kadiv'], $data['anggaranDivisi']->fresh()))
        ->toThrow(AuthorizationException::class);
});

it('FR-07 kadiv divisi lain tidak dapat mengirim rab divisi ini', function () {
    $data = siapkanRabDivisi();

    $divisiLain = Divisi::create(['kode' => 'MKT', 'nama' => 'Marketing']);
    $kadivLain = User::factory()->create(['divisi_id' => $divisiLain->id]);
    $kadivLain->assignRole(Peran::KepalaDivisi->value);

    PosAnggaran::create([
        'anggaran_divisi_id' => $data['anggaranDivisi']->id,
        'kategori_pos_id' => $data['kategori']->id,
        'uraian' => 'Pembelian ATK',
        'nominal' => 1_000_000,
    ]);

    expect(fn () => (new KirimRab)->handle($kadivLain, $data['anggaranDivisi']))
        ->toThrow(AuthorizationException::class);
});
