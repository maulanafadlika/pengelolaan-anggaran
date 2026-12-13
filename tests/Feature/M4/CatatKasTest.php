<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Kas\CatatKasKeluar;
use App\Actions\Kas\CatatKasMasuk;
use App\Enums\JenisKas;
use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Enums\StatusTahunAnggaran;
use App\Models\AnggaranDivisi;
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

function siapkanPosAktifUntukKas(int $nominalPos = 1_000_000): array
{
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $ceo = User::factory()->create();
    $ceo->assignRole(Peran::Ceo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, (int) now()->format('Y'));
    $anggaranDivisi = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisi->id)->first();
    AnggaranDivisi::whereKey($anggaranDivisi->id)->update(['status' => StatusRab::Disetujui->value]);
    $tahunAnggaran->status = StatusTahunAnggaran::Aktif;
    $tahunAnggaran->save();

    $posAnggaran = PosAnggaran::create([
        'anggaran_divisi_id' => $anggaranDivisi->id,
        'kategori_pos_id' => $kategori->id,
        'uraian' => 'Pembelian ATK',
        'nominal' => $nominalPos,
    ]);

    return compact('divisi', 'posAnggaran', 'cfo', 'ceo');
}

it('FR-22 cfo dapat mencatat kas masuk dengan nomor km otomatis', function () {
    $data = siapkanPosAktifUntukKas();

    $transaksi = (new CatatKasMasuk)->handle($data['cfo'], [
        'nominal' => 5_000_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Setoran modal kerja bulanan',
    ]);

    expect($transaksi->jenis)->toBe(JenisKas::Masuk);
    expect($transaksi->nomor)->toStartWith('KM-'.now()->format('Ym'));
});

it('FR-22 FR-23 cfo dapat mencatat kas keluar yang dibebankan ke pos dan menambah realisasi', function () {
    $data = siapkanPosAktifUntukKas(nominalPos: 1_000_000);

    $transaksi = (new CatatKasKeluar)->handle($data['cfo'], [
        'pos_anggaran_id' => $data['posAnggaran']->id,
        'nominal' => 300_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Pembelian ATK langsung ke toko',
    ]);

    expect($transaksi->jenis)->toBe(JenisKas::Keluar);
    expect($transaksi->nomor)->toStartWith('KK-'.now()->format('Ym'));
    expect($data['posAnggaran']->fresh()->realisasi)->toBe(300_000);
});

it('FR-23 AB-05 kas keluar tidak boleh melebihi sisa pos', function () {
    $data = siapkanPosAktifUntukKas(nominalPos: 200_000);

    expect(fn () => (new CatatKasKeluar)->handle($data['cfo'], [
        'pos_anggaran_id' => $data['posAnggaran']->id,
        'nominal' => 300_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Pembelian ATK melebihi anggaran',
    ]))->toThrow(ValidationException::class);

    expect($data['posAnggaran']->fresh()->realisasi)->toBe(0);
});

it('FR-24 sisa pos berkurang sejalan dengan total kas keluar', function () {
    $data = siapkanPosAktifUntukKas(nominalPos: 1_000_000);

    (new CatatKasKeluar)->handle($data['cfo'], [
        'pos_anggaran_id' => $data['posAnggaran']->id,
        'nominal' => 300_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Pembelian tahap 1',
    ]);

    (new CatatKasKeluar)->handle($data['cfo'], [
        'pos_anggaran_id' => $data['posAnggaran']->id,
        'nominal' => 200_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Pembelian tahap 2',
    ]);

    $pos = $data['posAnggaran']->fresh();
    expect($pos->realisasi)->toBe(500_000);
    expect($pos->nominal - $pos->realisasi)->toBe(500_000);
});

it('TA-09 kas masuk dan keluar dengan tanggal di luar tahun aktif ditolak', function () {
    $data = siapkanPosAktifUntukKas(nominalPos: 1_000_000);
    $tahunLain = (int) now()->format('Y') - 1;

    expect(fn () => (new CatatKasMasuk)->handle($data['cfo'], [
        'nominal' => 100_000,
        'tanggal' => "{$tahunLain}-06-15",
        'keterangan' => 'Kas masuk bertanggal tahun lalu',
    ]))->toThrow(ValidationException::class);

    expect(fn () => (new CatatKasKeluar)->handle($data['cfo'], [
        'pos_anggaran_id' => $data['posAnggaran']->id,
        'nominal' => 100_000,
        'tanggal' => "{$tahunLain}-06-15",
        'keterangan' => 'Kas keluar bertanggal tahun lalu',
    ]))->toThrow(ValidationException::class);
});

it('TA-09 kas masuk dan keluar dengan tanggal di dalam tahun aktif diterima', function () {
    $data = siapkanPosAktifUntukKas(nominalPos: 1_000_000);

    $masuk = (new CatatKasMasuk)->handle($data['cfo'], [
        'nominal' => 100_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Kas masuk bertanggal tahun aktif',
    ]);
    $keluar = (new CatatKasKeluar)->handle($data['cfo'], [
        'pos_anggaran_id' => $data['posAnggaran']->id,
        'nominal' => 100_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Kas keluar bertanggal tahun aktif',
    ]);

    expect($masuk)->not->toBeNull()
        ->and($keluar)->not->toBeNull();
});

it('TA-09 kas masuk ditolak kalau belum ada tahun anggaran aktif', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    expect(fn () => (new CatatKasMasuk)->handle($cfo, [
        'nominal' => 100_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Dicoba tanpa ada tahun anggaran aktif sama sekali',
    ]))->toThrow(ValidationException::class);
});

it('selain cfo tidak dapat mencatat transaksi kas', function () {
    $data = siapkanPosAktifUntukKas();

    expect(fn () => (new CatatKasMasuk)->handle($data['ceo'], [
        'nominal' => 100_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Percobaan ceo mencatat kas',
    ]))->toThrow(AuthorizationException::class);
});
