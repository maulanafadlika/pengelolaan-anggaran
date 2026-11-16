<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Pengajuan\AjukanPengajuan;
use App\Enums\JenisPengajuan;
use App\Enums\Peran;
use App\Enums\StatusPengajuan;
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

function siapkanPosAktif(): array
{
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);
    $ceo = User::factory()->create();
    $ceo->assignRole(Peran::Ceo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, (int) now()->format('Y'));
    $anggaranDivisi = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisi->id)->first();

    $posAnggaran = PosAnggaran::create([
        'anggaran_divisi_id' => $anggaranDivisi->id,
        'kategori_pos_id' => $kategori->id,
        'uraian' => 'Pembelian ATK',
        'nominal' => 5_000_000,
    ]);

    $staf = User::factory()->create(['divisi_id' => $divisi->id]);
    $staf->assignRole(Peran::Staf->value);

    $kadiv = User::factory()->create(['divisi_id' => $divisi->id]);
    $kadiv->assignRole(Peran::KepalaDivisi->value);

    return compact('divisi', 'posAnggaran', 'staf', 'kadiv', 'cfo', 'ceo', 'anggaranDivisi');
}

function aktifkanAnggaran(array $data): void
{
    AnggaranDivisi::whereKey($data['anggaranDivisi']->id)->update(['status' => StatusRab::Disetujui->value]);
    $tahunAnggaran = $data['anggaranDivisi']->tahunAnggaran;
    $tahunAnggaran->status = StatusTahunAnggaran::Aktif;
    $tahunAnggaran->save();
}

it('FR-12 staf dapat mengajukan reimburse dengan nota dan nomor otomatis', function () {
    $data = siapkanPosAktif();
    aktifkanAnggaran($data);

    $pengajuan = (new AjukanPengajuan)->handle($data['staf'], [
        'pos_anggaran_id' => $data['posAnggaran']->id,
        'jenis' => JenisPengajuan::Reimburse->value,
        'nominal' => 100_000,
        'tanggal_transaksi' => now()->toDateString(),
        'keterangan' => 'Pembelian kertas dan tinta printer',
    ], [
        ['path' => 'bukti-nota/x.jpg', 'nama_asli' => 'nota.jpg', 'mime' => 'image/jpeg', 'ukuran' => 1000],
    ]);

    expect($pengajuan->status)->toBe(StatusPengajuan::MenungguKadiv);
    expect($pengajuan->nomor)->toStartWith('PGJ-'.now()->format('Ym'));
    expect($pengajuan->buktiNota()->count())->toBe(1);
});

it('FR-13 reimburse tanpa nota ditolak', function () {
    $data = siapkanPosAktif();
    aktifkanAnggaran($data);

    expect(fn () => (new AjukanPengajuan)->handle($data['staf'], [
        'pos_anggaran_id' => $data['posAnggaran']->id,
        'jenis' => JenisPengajuan::Reimburse->value,
        'nominal' => 100_000,
        'tanggal_transaksi' => now()->toDateString(),
        'keterangan' => 'Pembelian kertas dan tinta printer',
    ], []))->toThrow(ValidationException::class);
});

it('FR-12 permintaan dana tidak wajib nota dan boleh tanggal masa depan', function () {
    $data = siapkanPosAktif();
    aktifkanAnggaran($data);

    $pengajuan = (new AjukanPengajuan)->handle($data['staf'], [
        'pos_anggaran_id' => $data['posAnggaran']->id,
        'jenis' => JenisPengajuan::PermintaanDana->value,
        'nominal' => 200_000,
        'tanggal_transaksi' => now()->addDays(5)->toDateString(),
        'keterangan' => 'Dana untuk perjalanan dinas minggu depan',
    ], []);

    expect($pengajuan->status)->toBe(StatusPengajuan::MenungguKadiv);
});

it('FR-15 pengajuan kepala divisi langsung menunggu cfo', function () {
    $data = siapkanPosAktif();
    aktifkanAnggaran($data);

    $pengajuan = (new AjukanPengajuan)->handle($data['kadiv'], [
        'pos_anggaran_id' => $data['posAnggaran']->id,
        'jenis' => JenisPengajuan::PermintaanDana->value,
        'nominal' => 150_000,
        'tanggal_transaksi' => now()->toDateString(),
        'keterangan' => 'Dana operasional kepala divisi',
    ], []);

    expect($pengajuan->status)->toBe(StatusPengajuan::MenungguCfo);
});

it('AB-01 pos anggaran harus aktif (tahun aktif) dan milik divisi pengaju', function () {
    $data = siapkanPosAktif();
    // tahun anggaran belum diaktifkan

    expect(fn () => (new AjukanPengajuan)->handle($data['staf'], [
        'pos_anggaran_id' => $data['posAnggaran']->id,
        'jenis' => JenisPengajuan::PermintaanDana->value,
        'nominal' => 100_000,
        'tanggal_transaksi' => now()->toDateString(),
        'keterangan' => 'Dana operasional tim IT',
    ], []))->toThrow(ValidationException::class);
});

it('AB-01 staf divisi lain tidak dapat memakai pos anggaran divisi ini', function () {
    $data = siapkanPosAktif();
    aktifkanAnggaran($data);

    $divisiLain = Divisi::create(['kode' => 'MKT', 'nama' => 'Marketing']);
    $stafLain = User::factory()->create(['divisi_id' => $divisiLain->id]);
    $stafLain->assignRole(Peran::Staf->value);

    expect(fn () => (new AjukanPengajuan)->handle($stafLain, [
        'pos_anggaran_id' => $data['posAnggaran']->id,
        'jenis' => JenisPengajuan::PermintaanDana->value,
        'nominal' => 100_000,
        'tanggal_transaksi' => now()->toDateString(),
        'keterangan' => 'Dana operasional tim marketing',
    ], []))->toThrow(ValidationException::class);
});

it('selain staf dan kadiv tidak dapat mengajukan', function () {
    $data = siapkanPosAktif();
    aktifkanAnggaran($data);

    expect(fn () => (new AjukanPengajuan)->handle($data['cfo'], [
        'pos_anggaran_id' => $data['posAnggaran']->id,
        'jenis' => JenisPengajuan::PermintaanDana->value,
        'nominal' => 100_000,
        'tanggal_transaksi' => now()->toDateString(),
        'keterangan' => 'Dana operasional CFO',
    ], []))->toThrow(AuthorizationException::class);
});
