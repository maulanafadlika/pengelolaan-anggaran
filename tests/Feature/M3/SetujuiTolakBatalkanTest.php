<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Pengajuan\AjukanPengajuan;
use App\Actions\Pengajuan\BatalkanPengajuan;
use App\Actions\Pengajuan\SetujuiPengajuan;
use App\Actions\Pengajuan\TolakPengajuan;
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

function siapkanPengajuanMenungguKadiv(): array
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

    $staf = User::factory()->create(['divisi_id' => $divisi->id]);
    $staf->assignRole(Peran::Staf->value);

    $kadiv = User::factory()->create(['divisi_id' => $divisi->id]);
    $kadiv->assignRole(Peran::KepalaDivisi->value);

    $pengajuan = (new AjukanPengajuan)->handle($staf, [
        'pos_anggaran_id' => $posAnggaran->id,
        'jenis' => JenisPengajuan::PermintaanDana->value,
        'nominal' => 100_000,
        'tanggal_transaksi' => now()->toDateString(),
        'keterangan' => 'Dana operasional pembelian ATK',
    ], []);

    return compact('divisi', 'posAnggaran', 'staf', 'kadiv', 'cfo', 'pengajuan');
}

it('FR-16 kadiv dapat menyetujui pengajuan stafnya sehingga menunggu cfo', function () {
    $data = siapkanPengajuanMenungguKadiv();

    $hasil = (new SetujuiPengajuan)->handle($data['kadiv'], $data['pengajuan']);

    expect($hasil->status)->toBe(StatusPengajuan::MenungguCfo);
    expect($hasil->persetujuan()->count())->toBe(1);
});

it('AB-09 kadiv divisi lain tidak dapat menyetujui pengajuan ini', function () {
    $data = siapkanPengajuanMenungguKadiv();
    $divisiLain = Divisi::create(['kode' => 'MKT', 'nama' => 'Marketing']);
    $kadivLain = User::factory()->create(['divisi_id' => $divisiLain->id]);
    $kadivLain->assignRole(Peran::KepalaDivisi->value);

    expect(fn () => (new SetujuiPengajuan)->handle($kadivLain, $data['pengajuan']))
        ->toThrow(AuthorizationException::class);
});

it('FR-16 AB-07 kadiv dapat menolak pengajuan dengan alasan wajib', function () {
    $data = siapkanPengajuanMenungguKadiv();

    $hasil = (new TolakPengajuan)->handle($data['kadiv'], $data['pengajuan'], 'Keterangan tidak jelas.');

    expect($hasil->status)->toBe(StatusPengajuan::Ditolak);
});

it('FR-16 penolakan wajib menyertakan alasan', function () {
    $data = siapkanPengajuanMenungguKadiv();

    expect(fn () => (new TolakPengajuan)->handle($data['kadiv'], $data['pengajuan'], ''))
        ->toThrow(ValidationException::class);
});

it('FR-20 pengaju dapat membatalkan pengajuan selama menunggu kadiv', function () {
    $data = siapkanPengajuanMenungguKadiv();

    $hasil = (new BatalkanPengajuan)->handle($data['staf'], $data['pengajuan']);

    expect($hasil->status)->toBe(StatusPengajuan::Dibatalkan);
});

it('FR-20 pengaju tidak dapat membatalkan setelah menunggu cfo', function () {
    $data = siapkanPengajuanMenungguKadiv();
    (new SetujuiPengajuan)->handle($data['kadiv'], $data['pengajuan']);

    expect(fn () => (new BatalkanPengajuan)->handle($data['staf'], $data['pengajuan']->fresh()))
        ->toThrow(AuthorizationException::class);
});

it('FR-20 pengguna lain tidak dapat membatalkan pengajuan orang lain', function () {
    $data = siapkanPengajuanMenungguKadiv();

    expect(fn () => (new BatalkanPengajuan)->handle($data['kadiv'], $data['pengajuan']))
        ->toThrow(AuthorizationException::class);
});

it('FR-21 pengajuan yang ditolak tidak dapat disetujui atau dicairkan lagi', function () {
    $data = siapkanPengajuanMenungguKadiv();
    (new TolakPengajuan)->handle($data['kadiv'], $data['pengajuan'], 'Tidak sesuai ketentuan.');

    expect(fn () => (new SetujuiPengajuan)->handle($data['kadiv'], $data['pengajuan']->fresh()))
        ->toThrow(AuthorizationException::class);
});
