<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Kas\BuatTransaksiPembalik;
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
use App\Models\TransaksiKas;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

function siapkanKasKeluarUntukKoreksi(): array
{
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, (int) now()->format('Y'));
    $anggaranDivisi = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisi->id)->first();
    AnggaranDivisi::whereKey($anggaranDivisi->id)->update(['status' => StatusRab::Disetujui->value]);
    $tahunAnggaran->status = StatusTahunAnggaran::Aktif;
    $tahunAnggaran->save();

    $posAnggaran = PosAnggaran::create([
        'anggaran_divisi_id' => $anggaranDivisi->id,
        'kategori_pos_id' => $kategori->id,
        'uraian' => 'Pembelian ATK',
        'nominal' => 1_000_000,
    ]);

    $transaksiAsli = (new CatatKasKeluar)->handle($cfo, [
        'pos_anggaran_id' => $posAnggaran->id,
        'nominal' => 300_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Pembelian ATK (salah catat)',
    ]);

    return compact('divisi', 'posAnggaran', 'cfo', 'transaksiAsli');
}

it('FR-25 transaksi pembalik mengembalikan realisasi dan tidak menghapus transaksi asli', function () {
    $data = siapkanKasKeluarUntukKoreksi();

    $pembalik = (new BuatTransaksiPembalik)->handle($data['cfo'], $data['transaksiAsli'], 'Salah catat nominal, dikoreksi.');

    expect($pembalik->jenis)->toBe(JenisKas::Masuk);
    expect($pembalik->pembalik_dari_id)->toBe($data['transaksiAsli']->id);
    expect($data['posAnggaran']->fresh()->realisasi)->toBe(0);
    expect(TransaksiKas::whereKey($data['transaksiAsli']->id)->exists())->toBeTrue();
    expect(TransaksiKas::count())->toBe(2);
});

it('FR-25 alasan koreksi wajib diisi', function () {
    $data = siapkanKasKeluarUntukKoreksi();

    expect(fn () => (new BuatTransaksiPembalik)->handle($data['cfo'], $data['transaksiAsli'], ''))
        ->toThrow(ValidationException::class);
});

it('FR-25 koreksi kas masuk menghasilkan pembalik berjenis keluar tanpa mengubah pos', function () {
    $data = siapkanKasKeluarUntukKoreksi();

    $kasMasuk = (new CatatKasMasuk)->handle($data['cfo'], [
        'nominal' => 500_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Setoran salah catat',
    ]);

    $pembalik = (new BuatTransaksiPembalik)->handle($data['cfo'], $kasMasuk, 'Salah input nominal setoran.');

    expect($pembalik->jenis)->toBe(JenisKas::Keluar);
    expect($data['posAnggaran']->fresh()->realisasi)->toBe(300_000);
});
