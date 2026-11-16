<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Anggaran\KembalikanRab;
use App\Actions\Anggaran\KirimRab;
use App\Actions\Anggaran\SetujuiRab;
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

function siapkanRabDikirim(): array
{
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $kadiv = User::factory()->create(['divisi_id' => $divisi->id]);
    $kadiv->assignRole(Peran::KepalaDivisi->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, 2027);
    $anggaranDivisi = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisi->id)->first();

    PosAnggaran::create([
        'anggaran_divisi_id' => $anggaranDivisi->id,
        'kategori_pos_id' => $kategori->id,
        'uraian' => 'Pembelian ATK',
        'nominal' => 1_000_000,
    ]);

    $anggaranDivisi = (new KirimRab)->handle($kadiv, $anggaranDivisi);

    return compact('divisi', 'cfo', 'kadiv', 'tahunAnggaran', 'anggaranDivisi');
}

it('FR-09 cfo dapat menyetujui rab yang dikirim', function () {
    $data = siapkanRabDikirim();

    $hasil = (new SetujuiRab)->handle($data['cfo'], $data['anggaranDivisi']);

    expect($hasil->status)->toBe(StatusRab::Disetujui);
});

it('FR-09 cfo dapat mengembalikan rab dengan catatan wajib tersimpan sebagai riwayat revisi', function () {
    $data = siapkanRabDikirim();

    $hasil = (new KembalikanRab)->handle($data['cfo'], $data['anggaranDivisi'], 'Uraian pos ATK kurang detail.');

    expect($hasil->status)->toBe(StatusRab::Dikembalikan);
    expect($hasil->catatanRevisi()->count())->toBe(1);
    expect($hasil->catatanRevisi()->first()->catatan)->toBe('Uraian pos ATK kurang detail.');
});

it('FR-09 pengembalian rab wajib menyertakan catatan', function () {
    $data = siapkanRabDikirim();

    expect(fn () => (new KembalikanRab)->handle($data['cfo'], $data['anggaranDivisi'], ''))
        ->toThrow(ValidationException::class);
});

it('FR-09 rab yang dikembalikan dapat diisi ulang dan dikirim kembali oleh kadiv', function () {
    $data = siapkanRabDikirim();

    $anggaranDivisi = (new KembalikanRab)->handle($data['cfo'], $data['anggaranDivisi'], 'Perbaiki uraian.');

    $hasil = (new KirimRab)->handle($data['kadiv'], $anggaranDivisi);

    expect($hasil->status)->toBe(StatusRab::Dikirim);
});

it('FR-09 selain cfo tidak dapat menyetujui rab', function () {
    $data = siapkanRabDikirim();

    expect(fn () => (new SetujuiRab)->handle($data['kadiv'], $data['anggaranDivisi']))
        ->toThrow(AuthorizationException::class);
});
