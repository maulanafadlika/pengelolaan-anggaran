<?php

use App\Models\Divisi;
use App\Models\KategoriPos;
use Illuminate\Database\QueryException;

it('FR-05 kode divisi harus unik', function () {
    Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);

    expect(fn () => Divisi::create(['kode' => 'IT', 'nama' => 'Duplikat']))
        ->toThrow(QueryException::class);
});

it('FR-05 kode kategori pos harus unik', function () {
    KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    expect(fn () => KategoriPos::create(['kode' => 'ATK', 'nama' => 'Duplikat']))
        ->toThrow(QueryException::class);
});

it('FR-05 pos yang sudah dipakai hanya dinonaktifkan, tidak dihapus', function () {
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $kategori->update(['is_active' => false]);

    expect(KategoriPos::find($kategori->id))->not->toBeNull();
    expect($kategori->refresh()->is_active)->toBeFalse();
});
