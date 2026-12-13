<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Kas\BuatTransaksiPembalik;
use App\Actions\Kas\CatatKasKeluar;
use App\Actions\Kas\CatatKasMasuk;
use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Enums\StatusTahunAnggaran;
use App\Filament\Pages\LaporanKeuangan;
use App\Models\AnggaranDivisi;
use App\Models\Divisi;
use App\Models\KategoriPos;
use App\Models\PosAnggaran;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

function siapkanTahunAktifUntukKas(int $tahun, User $cfo): TahunAnggaran
{
    $tahunAnggaran = (new BukaPeriode)->handle($cfo, $tahun);
    $tahunAnggaran->status = StatusTahunAnggaran::Aktif;
    $tahunAnggaran->save();

    return $tahunAnggaran;
}

function tambahPosUntukDivisiTahun(TahunAnggaran $tahunAnggaran, Divisi $divisi, int $nominalPos = 10_000_000): PosAnggaran
{
    $kategori = KategoriPos::firstOrCreate(['kode' => 'OPS'], ['nama' => 'Operasional']);

    // BukaPeriode sudah otomatis membuat baris AnggaranDivisi (status Draf) untuk
    // setiap divisi yang sudah ada saat periode dibuka — pakai ulang baris itu
    // kalau sudah ada, jangan buat baru (unik per tahun_anggaran_id+divisi_id).
    $anggaranDivisi = AnggaranDivisi::firstOrNew([
        'tahun_anggaran_id' => $tahunAnggaran->id,
        'divisi_id' => $divisi->id,
    ]);
    $anggaranDivisi->forceFill(['status' => StatusRab::Disetujui])->save();

    return PosAnggaran::create([
        'anggaran_divisi_id' => $anggaranDivisi->id,
        'kategori_pos_id' => $kategori->id,
        'uraian' => 'Pos Operasional',
        'nominal' => $nominalPos,
    ]);
}

it('TA-04 total kas berubah sesuai filter tahun, dipatok ke tanggal transaksi bukan tahun pos anggaran', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);

    // 2025 Aktif dulu — kas yang dicatat di sini sah bertanggal 2025 (TA-09).
    $tahun2025 = siapkanTahunAktifUntukKas(2025, $cfo);
    $pos2025 = tambahPosUntukDivisiTahun($tahun2025, $divisi);

    (new CatatKasKeluar)->handle($cfo, [
        'pos_anggaran_id' => $pos2025->id,
        'nominal' => 500_000,
        'tanggal' => '2025-06-15',
        'keterangan' => 'Kas keluar bertanggal 2025',
    ]);
    (new CatatKasMasuk)->handle($cfo, [
        'nominal' => 1_000_000,
        'tanggal' => '2025-03-10',
        'keterangan' => 'Kas masuk bertanggal 2025',
    ]);

    // 2025 selesai, 2026 jadi Aktif — kas berikutnya sah bertanggal 2026.
    $tahun2025->status = StatusTahunAnggaran::Selesai;
    $tahun2025->save();
    $tahun2026 = siapkanTahunAktifUntukKas(2026, $cfo);
    $pos2026 = tambahPosUntukDivisiTahun($tahun2026, $divisi);

    (new CatatKasKeluar)->handle($cfo, [
        'pos_anggaran_id' => $pos2026->id,
        'nominal' => 300_000,
        'tanggal' => '2026-01-20',
        'keterangan' => 'Kas keluar bertanggal 2026',
    ]);

    $this->actingAs($cfo);

    $tanpaFilter = Livewire::test(LaporanKeuangan::class);
    expect($tanpaFilter->instance()->getTotalKasKeluar())->toBe(800_000)
        ->and($tanpaFilter->instance()->getTotalKasMasuk())->toBe(1_000_000);

    $filter2025 = Livewire::test(LaporanKeuangan::class)->filterTable('tahun_anggaran', $tahun2025->id);
    expect($filter2025->instance()->getTotalKasKeluar())->toBe(500_000)
        ->and($filter2025->instance()->getTotalKasMasuk())->toBe(1_000_000);

    $filter2026 = Livewire::test(LaporanKeuangan::class)->filterTable('tahun_anggaran', $tahun2026->id);
    expect($filter2026->instance()->getTotalKasKeluar())->toBe(300_000)
        ->and($filter2026->instance()->getTotalKasMasuk())->toBe(0);
});

it('TA-04 filter divisi membatasi kas keluar ke pos divisi itu, kas masuk tetap tanpa pembagian divisi', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);
    $tahun = siapkanTahunAktifUntukKas(2026, $cfo);

    $divisiIt = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $divisiMkt = Divisi::create(['kode' => 'MKT', 'nama' => 'Marketing']);
    $posIt = tambahPosUntukDivisiTahun($tahun, $divisiIt);
    $posMkt = tambahPosUntukDivisiTahun($tahun, $divisiMkt);

    (new CatatKasKeluar)->handle($cfo, [
        'pos_anggaran_id' => $posIt->id,
        'nominal' => 200_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Kas keluar divisi IT',
    ]);
    (new CatatKasKeluar)->handle($cfo, [
        'pos_anggaran_id' => $posMkt->id,
        'nominal' => 700_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Kas keluar divisi MKT',
    ]);
    (new CatatKasMasuk)->handle($cfo, [
        'nominal' => 1_500_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Kas masuk kantor',
    ]);

    $this->actingAs($cfo);

    $page = Livewire::test(LaporanKeuangan::class)->filterTable('divisi', $divisiIt->id);

    expect($page->instance()->getTotalKasKeluar())->toBe(200_000)
        ->and($page->instance()->getLabelTotalKasKeluar())->toBe('Total Kas Keluar Divisi Teknologi Informasi')
        ->and($page->instance()->isDivisiTerpilih())->toBeTrue();

    $html = $page->html();
    expect($html)->toContain('Kas masuk adalah kas kantor, tidak dibagi per divisi');
});

it('TA-04 transaksi pembalik ikut terhitung di tahun sesuai tanggalnya sendiri', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);

    // Kas asli dicatat sah selagi 2025 Aktif.
    $tahun2025 = siapkanTahunAktifUntukKas(2025, $cfo);
    $pos2025 = tambahPosUntukDivisiTahun($tahun2025, $divisi);

    $asli = (new CatatKasKeluar)->handle($cfo, [
        'pos_anggaran_id' => $pos2025->id,
        'nominal' => 400_000,
        'tanggal' => '2025-05-01',
        'keterangan' => 'Kas keluar salah catat, bertanggal 2025',
    ]);

    // 2025 selesai, 2026 Aktif — BuatTransaksiPembalik selalu memakai now()
    // sebagai tanggal (lihat laporan Bagian A.2), jadi otomatis bertanggal 2026.
    $tahun2025->status = StatusTahunAnggaran::Selesai;
    $tahun2025->save();
    $tahun2026 = siapkanTahunAktifUntukKas(2026, $cfo);

    (new BuatTransaksiPembalik)->handle($cfo, $asli, 'Salah pos, dikoreksi');

    $this->actingAs($cfo);

    $page2025 = Livewire::test(LaporanKeuangan::class)->filterTable('tahun_anggaran', $tahun2025->id);
    expect($page2025->instance()->getTotalKasKeluar())->toBe(400_000)
        ->and($page2025->instance()->getTotalKasMasuk())->toBe(0);

    $page2026 = Livewire::test(LaporanKeuangan::class)->filterTable('tahun_anggaran', $tahun2026->id);
    expect($page2026->instance()->getTotalKasMasuk())->toBe(400_000)
        ->and($page2026->instance()->getTotalKasKeluar())->toBe(0);
});

it('TA-04 jumlah query total kas tidak bertambah seiring jumlah transaksi', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);
    $tahun = siapkanTahunAktifUntukKas(2026, $cfo);
    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $pos = tambahPosUntukDivisiTahun($tahun, $divisi);

    (new CatatKasKeluar)->handle($cfo, [
        'pos_anggaran_id' => $pos->id,
        'nominal' => 10_000,
        'tanggal' => now()->toDateString(),
        'keterangan' => 'Transaksi 1',
    ]);

    DB::enableQueryLog();
    $this->actingAs($cfo)->get('/laporan-keuangan');
    $jumlahQuerySatuTransaksi = count(DB::getQueryLog());
    DB::disableQueryLog();
    DB::flushQueryLog();

    for ($i = 2; $i <= 20; $i++) {
        (new CatatKasKeluar)->handle($cfo, [
            'pos_anggaran_id' => $pos->id,
            'nominal' => 10_000,
            'tanggal' => now()->toDateString(),
            'keterangan' => "Transaksi {$i}",
        ]);
    }

    DB::enableQueryLog();
    $this->actingAs($cfo)->get('/laporan-keuangan');
    $jumlahQueryDuaPuluhTransaksi = count(DB::getQueryLog());
    DB::flushQueryLog();

    expect($jumlahQueryDuaPuluhTransaksi)->toBe($jumlahQuerySatuTransaksi);
});
