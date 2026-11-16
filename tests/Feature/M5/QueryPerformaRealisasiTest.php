<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Models\AnggaranDivisi;
use App\Models\Divisi;
use App\Models\KategoriPos;
use App\Models\PosAnggaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

it('FR-26 jumlah query halaman realisasi tidak bertambah seiring jumlah pos', function () {
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, (int) now()->format('Y'));
    $anggaranDivisi = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisi->id)->first();
    AnggaranDivisi::whereKey($anggaranDivisi->id)->update(['status' => StatusRab::Disetujui->value]);

    PosAnggaran::create(['anggaran_divisi_id' => $anggaranDivisi->id, 'kategori_pos_id' => $kategori->id, 'uraian' => 'Pos 1', 'nominal' => 1_000_000]);

    DB::enableQueryLog();
    $this->actingAs($cfo)->get('/realisasi-anggaran');
    $jumlahQuerySatuPos = count(DB::getQueryLog());
    DB::disableQueryLog();
    DB::flushQueryLog();

    for ($i = 2; $i <= 20; $i++) {
        $kategoriLain = KategoriPos::create(['kode' => "KAT{$i}", 'nama' => "Kategori {$i}"]);
        PosAnggaran::create(['anggaran_divisi_id' => $anggaranDivisi->id, 'kategori_pos_id' => $kategoriLain->id, 'uraian' => "Pos {$i}", 'nominal' => 1_000_000]);
    }

    DB::enableQueryLog();
    $this->actingAs($cfo)->get('/realisasi-anggaran');
    $jumlahQueryDuaPuluhPos = count(DB::getQueryLog());
    DB::flushQueryLog();

    expect($jumlahQueryDuaPuluhPos)->toBe($jumlahQuerySatuPos);
});
