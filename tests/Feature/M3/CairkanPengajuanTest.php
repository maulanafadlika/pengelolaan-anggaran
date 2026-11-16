<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Pengajuan\AjukanPengajuan;
use App\Actions\Pengajuan\CairkanPengajuan;
use App\Actions\Pengajuan\SetujuiPengajuan;
use App\Enums\JenisPengajuan;
use App\Enums\Peran;
use App\Enums\StatusPengajuan;
use App\Enums\StatusRab;
use App\Enums\StatusTahunAnggaran;
use App\Models\AnggaranDivisi;
use App\Models\Divisi;
use App\Models\KategoriPos;
use App\Models\PosAnggaran;
use App\Models\TransaksiKas;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

function siapkanPengajuanMenungguCfo(int $nominalPos, int $nominalPengajuan): array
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
        'nominal' => $nominalPos,
    ]);

    $staf = User::factory()->create(['divisi_id' => $divisi->id]);
    $staf->assignRole(Peran::Staf->value);

    $kadiv = User::factory()->create(['divisi_id' => $divisi->id]);
    $kadiv->assignRole(Peran::KepalaDivisi->value);

    $pengajuan = (new AjukanPengajuan)->handle($staf, [
        'pos_anggaran_id' => $posAnggaran->id,
        'jenis' => JenisPengajuan::PermintaanDana->value,
        'nominal' => $nominalPengajuan,
        'tanggal_transaksi' => now()->toDateString(),
        'keterangan' => 'Dana operasional pembelian ATK',
    ], []);

    $pengajuan = (new SetujuiPengajuan)->handle($kadiv, $pengajuan);

    return compact('divisi', 'posAnggaran', 'staf', 'kadiv', 'cfo', 'pengajuan');
}

it('FR-18 cfo mencairkan dana membuat kas keluar dan menambah realisasi pos sekaligus', function () {
    $data = siapkanPengajuanMenungguCfo(nominalPos: 1_000_000, nominalPengajuan: 300_000);

    $hasil = (new CairkanPengajuan)->handle($data['cfo'], $data['pengajuan']);

    expect($hasil->status)->toBe(StatusPengajuan::Dicairkan);
    expect($data['posAnggaran']->fresh()->realisasi)->toBe(300_000);

    $transaksiKas = TransaksiKas::where('pengajuan_id', $hasil->id)->first();
    expect($transaksiKas)->not->toBeNull();
    expect($transaksiKas->nominal)->toBe(300_000);
    expect($transaksiKas->nomor)->toStartWith('KK-'.now()->format('Ym'));
});

it('FR-17 pencairan melebihi sisa pos ditolak dan tidak mengubah apa pun', function () {
    $data = siapkanPengajuanMenungguCfo(nominalPos: 200_000, nominalPengajuan: 300_000);

    expect(fn () => (new CairkanPengajuan)->handle($data['cfo'], $data['pengajuan']))
        ->toThrow(ValidationException::class);

    expect($data['posAnggaran']->fresh()->realisasi)->toBe(0);
    expect($data['pengajuan']->fresh()->status)->toBe(StatusPengajuan::MenungguCfo);
    expect(TransaksiKas::count())->toBe(0);
});

it('FR-18 pencairan dua kali hanya membuat satu transaksi kas', function () {
    $data = siapkanPengajuanMenungguCfo(nominalPos: 1_000_000, nominalPengajuan: 300_000);

    (new CairkanPengajuan)->handle($data['cfo'], $data['pengajuan']);

    expect(fn () => (new CairkanPengajuan)->handle($data['cfo'], $data['pengajuan']->fresh()))
        ->toThrow(AuthorizationException::class);

    expect(TransaksiKas::count())->toBe(1);
    expect($data['posAnggaran']->fresh()->realisasi)->toBe(300_000);
});

it('selain cfo tidak dapat mencairkan pengajuan', function () {
    $data = siapkanPengajuanMenungguCfo(nominalPos: 1_000_000, nominalPengajuan: 300_000);

    expect(fn () => (new CairkanPengajuan)->handle($data['kadiv'], $data['pengajuan']))
        ->toThrow(AuthorizationException::class);
});
