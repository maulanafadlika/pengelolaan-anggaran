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

function tambahRabUntukDivisiBaru(string $kode, $tahunAnggaran, $kategori): void
{
    $divisi = Divisi::create(['kode' => $kode, 'nama' => "Divisi {$kode}"]);

    $anggaranDivisi = new AnggaranDivisi([
        'tahun_anggaran_id' => $tahunAnggaran->id,
        'divisi_id' => $divisi->id,
    ]);
    $anggaranDivisi->status = StatusRab::Draf;
    $anggaranDivisi->save();

    PosAnggaran::create([
        'anggaran_divisi_id' => $anggaranDivisi->id,
        'kategori_pos_id' => $kategori->id,
        'uraian' => 'Pos',
        'nominal' => 1_000_000,
    ]);
}

it('FR-10 jumlah query konsolidasi rab tidak bertambah seiring jumlah divisi', function () {
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, 2027);

    tambahRabUntukDivisiBaru('D1', $tahunAnggaran, $kategori);

    DB::enableQueryLog();
    $this->actingAs($cfo)->get('/anggaran-divisis');
    $jumlahQueryDenganSatuDivisi = count(DB::getQueryLog());
    DB::disableQueryLog();
    DB::flushQueryLog();

    for ($i = 2; $i <= 20; $i++) {
        tambahRabUntukDivisiBaru("D{$i}", $tahunAnggaran, $kategori);
    }

    DB::enableQueryLog();
    $this->actingAs($cfo)->get('/anggaran-divisis');
    $jumlahQueryDenganDuaPuluhDivisi = count(DB::getQueryLog());
    DB::flushQueryLog();

    expect($jumlahQueryDenganDuaPuluhDivisi)->toBe($jumlahQueryDenganSatuDivisi);
});
