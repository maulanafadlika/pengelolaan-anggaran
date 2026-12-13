<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Filament\Exports\PosAnggaranExporter;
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

it('FR-28 kolom sisa pada ekspor laporan realisasi tidak melempar error dan menghitung benar', function () {
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, (int) now()->format('Y'));
    $anggaranDivisi = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisi->id)->first();
    AnggaranDivisi::whereKey($anggaranDivisi->id)->update(['status' => StatusRab::Disetujui->value]);

    $pos = PosAnggaran::create([
        'anggaran_divisi_id' => $anggaranDivisi->id,
        'kategori_pos_id' => $kategori->id,
        'uraian' => 'Pembelian ATK',
        'nominal' => 1_000_000,
    ]);
    $pos->forceFill(['realisasi' => 400_000])->save();
    $pos->load(['anggaranDivisi.divisi', 'anggaranDivisi.tahunAnggaran', 'kategoriPos']);

    $row = PosAnggaranExporter::test(columnMap: [
        'nominal' => 'Anggaran',
        'realisasi' => 'Realisasi',
        'sisa' => 'Sisa',
    ])->export($pos);

    expect($row)->toBe(['Rp 1.000.000', 'Rp 400.000', 'Rp 600.000']);
});
