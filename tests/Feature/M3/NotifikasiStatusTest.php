<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Pengajuan\AjukanPengajuan;
use App\Actions\Pengajuan\CairkanPengajuan;
use App\Actions\Pengajuan\SetujuiPengajuan;
use App\Actions\Pengajuan\TolakPengajuan;
use App\Enums\JenisPengajuan;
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

it('FR-19 notifikasi dikirim ke kadiv, cfo, dan pengaju pada tiap perubahan status', function () {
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

    // Pengguna tak terkait: tidak boleh ikut menerima notifikasi pengajuan ini.
    $stafLain = User::factory()->create();
    $stafLain->assignRole(Peran::Staf->value);

    $pengajuan = (new AjukanPengajuan)->handle($staf, [
        'pos_anggaran_id' => $posAnggaran->id,
        'jenis' => JenisPengajuan::PermintaanDana->value,
        'nominal' => 100_000,
        'tanggal_transaksi' => now()->toDateString(),
        'keterangan' => 'Dana operasional pembelian ATK',
    ], []);

    expect($kadiv->fresh()->unreadNotifications()->count())->toBe(1)
        ->and($kadiv->fresh()->unreadNotifications()->first()->data['title'])
        ->toBe("Pengajuan {$pengajuan->nomor} menunggu persetujuan Anda")
        ->and($staf->fresh()->unreadNotifications()->count())->toBe(0)
        ->and($stafLain->fresh()->unreadNotifications()->count())->toBe(0);

    $pengajuan = (new SetujuiPengajuan)->handle($kadiv, $pengajuan);
    expect($cfo->fresh()->unreadNotifications()->count())->toBe(1)
        ->and($cfo->fresh()->unreadNotifications()->first()->data['title'])
        ->toBe("Pengajuan {$pengajuan->nomor} menunggu verifikasi Anda")
        ->and($stafLain->fresh()->unreadNotifications()->count())->toBe(0);

    (new CairkanPengajuan)->handle($cfo, $pengajuan->fresh());
    expect($staf->fresh()->unreadNotifications()->count())->toBe(1)
        ->and($staf->fresh()->unreadNotifications()->first()->data['title'])
        ->toBe("Pengajuan {$pengajuan->nomor} telah dicairkan")
        ->and($stafLain->fresh()->unreadNotifications()->count())->toBe(0);
});

it('FR-19 pengaju mendapat notifikasi saat pengajuan ditolak', function () {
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

    // Pengguna tak terkait: tidak boleh ikut menerima notifikasi pengajuan ini.
    $stafLain = User::factory()->create();
    $stafLain->assignRole(Peran::Staf->value);

    $pengajuan = (new AjukanPengajuan)->handle($staf, [
        'pos_anggaran_id' => $posAnggaran->id,
        'jenis' => JenisPengajuan::PermintaanDana->value,
        'nominal' => 100_000,
        'tanggal_transaksi' => now()->toDateString(),
        'keterangan' => 'Dana operasional pembelian ATK',
    ], []);

    (new TolakPengajuan)->handle($kadiv, $pengajuan, 'Tidak sesuai ketentuan.');

    expect($staf->fresh()->unreadNotifications()->count())->toBe(1)
        ->and($staf->fresh()->unreadNotifications()->first()->data['title'])
        ->toBe("Pengajuan {$pengajuan->nomor} ditolak")
        ->and($stafLain->fresh()->unreadNotifications()->count())->toBe(0);
});
