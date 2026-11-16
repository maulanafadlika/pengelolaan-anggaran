<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Enums\StatusTahunAnggaran;
use App\Models\AnggaranDivisi;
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

it('FR-26 kepala divisi hanya melihat realisasi divisinya sendiri', function () {
    $divisiA = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $divisiB = Divisi::create(['kode' => 'MKT', 'nama' => 'Marketing']);
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, (int) now()->format('Y'));
    $anggaranA = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisiA->id)->first();
    $anggaranB = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisiB->id)->first();
    AnggaranDivisi::whereIn('id', [$anggaranA->id, $anggaranB->id])->update(['status' => StatusRab::Disetujui->value]);
    $tahunAnggaran->status = StatusTahunAnggaran::Aktif;
    $tahunAnggaran->save();

    PosAnggaran::create(['anggaran_divisi_id' => $anggaranA->id, 'kategori_pos_id' => $kategori->id, 'uraian' => 'Pos A', 'nominal' => 1_000_000]);
    PosAnggaran::create(['anggaran_divisi_id' => $anggaranB->id, 'kategori_pos_id' => $kategori->id, 'uraian' => 'Pos B', 'nominal' => 2_000_000]);

    $kadivA = User::factory()->create(['divisi_id' => $divisiA->id]);
    $kadivA->assignRole(Peran::KepalaDivisi->value);

    $this->actingAs($kadivA)->get('/realisasi-anggaran')
        ->assertOk()
        ->assertSee('Pos A')
        ->assertDontSee('Pos B');
});

it('FR-26 cfo melihat realisasi semua divisi', function () {
    $divisiA = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, (int) now()->format('Y'));
    $anggaranA = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisiA->id)->first();

    PosAnggaran::create(['anggaran_divisi_id' => $anggaranA->id, 'kategori_pos_id' => $kategori->id, 'uraian' => 'Pos A', 'nominal' => 1_000_000]);

    $this->actingAs($cfo)->get('/realisasi-anggaran')
        ->assertOk()
        ->assertSee('Pos A');
});

it('staf tidak dapat membuka halaman realisasi anggaran', function () {
    $staf = User::factory()->create();
    $staf->assignRole(Peran::Staf->value);

    $this->actingAs($staf)->get('/realisasi-anggaran')->assertForbidden();
});
