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

function siapkanTahunAktifUntukKas(int $tahun): array
{
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, $tahun);
    $tahunAnggaran->status = StatusTahunAnggaran::Aktif;
    $tahunAnggaran->save();

    return compact('tahunAnggaran', 'cfo');
}

function tambahPosDivisiUntukKas(TahunAnggaran $tahunAnggaran, string $kodeDivisi, int $nominalPos = 10_000_000): array
{
    $nama = match ($kodeDivisi) {
        'IT' => 'Teknologi Informasi',
        'MKT' => 'Marketing',
        default => $kodeDivisi,
    };
    $divisi = Divisi::create(['kode' => $kodeDivisi, 'nama' => $nama]);
    $kategori = KategoriPos::firstOrCreate(['kode' => 'OPS'], ['nama' => 'Operasional']);

    $anggaranDivisi = new AnggaranDivisi([
        'tahun_anggaran_id' => $tahunAnggaran->id,
        'divisi_id' => $divisi->id,
    ]);
    $anggaranDivisi->forceFill(['status' => StatusRab::Disetujui])->save();

    $pos = PosAnggaran::create([
        'anggaran_divisi_id' => $anggaranDivisi->id,
        'kategori_pos_id' => $kategori->id,
        'uraian' => 'Pos Operasional',
        'nominal' => $nominalPos,
    ]);

    return compact('divisi', 'pos');
}

it('TA-04 total kas berubah sesuai filter tahun, dipatok ke tanggal transaksi bukan tahun pos anggaran', function () {
    $tahun = siapkanTahunAktifUntukKas(2026);
    ['pos' => $pos] = tambahPosDivisiUntukKas($tahun['tahunAnggaran'], 'IT');
    $cfo = $tahun['cfo'];

    // Sengaja bertanggal 2025 walau pos-nya milik tahun anggaran 2026 (Aktif) —
    // membuktikan patokannya tanggal transaksi, bukan tahun anggaran pos.
    (new CatatKasKeluar)->handle($cfo, [
        'pos_anggaran_id' => $pos->id,
        'nominal' => 500_000,
        'tanggal' => '2025-06-15',
        'keterangan' => 'Kas keluar bertanggal 2025',
    ]);
    (new CatatKasMasuk)->handle($cfo, [
        'nominal' => 1_000_000,
        'tanggal' => '2025-03-10',
        'keterangan' => 'Kas masuk bertanggal 2025',
    ]);
    (new CatatKasKeluar)->handle($cfo, [
        'pos_anggaran_id' => $pos->id,
        'nominal' => 300_000,
        'tanggal' => '2026-01-20',
        'keterangan' => 'Kas keluar bertanggal 2026',
    ]);

    (new BukaPeriode)->handle($cfo, 2025);
    $idTahun2025 = TahunAnggaran::where('tahun', 2025)->value('id');
    $idTahun2026 = TahunAnggaran::where('tahun', 2026)->value('id');

    $this->actingAs($cfo);

    $tanpaFilter = Livewire::test(LaporanKeuangan::class);
    expect($tanpaFilter->instance()->getTotalKasKeluar())->toBe(800_000)
        ->and($tanpaFilter->instance()->getTotalKasMasuk())->toBe(1_000_000);

    $filter2025 = Livewire::test(LaporanKeuangan::class)->filterTable('tahun_anggaran', $idTahun2025);
    expect($filter2025->instance()->getTotalKasKeluar())->toBe(500_000)
        ->and($filter2025->instance()->getTotalKasMasuk())->toBe(1_000_000);

    $filter2026 = Livewire::test(LaporanKeuangan::class)->filterTable('tahun_anggaran', $idTahun2026);
    expect($filter2026->instance()->getTotalKasKeluar())->toBe(300_000)
        ->and($filter2026->instance()->getTotalKasMasuk())->toBe(0);
});

it('TA-04 filter divisi membatasi kas keluar ke pos divisi itu, kas masuk tetap tanpa pembagian divisi', function () {
    $tahun = siapkanTahunAktifUntukKas(2026);
    ['divisi' => $divisiIt, 'pos' => $posIt] = tambahPosDivisiUntukKas($tahun['tahunAnggaran'], 'IT');
    ['pos' => $posMkt] = tambahPosDivisiUntukKas($tahun['tahunAnggaran'], 'MKT');
    $cfo = $tahun['cfo'];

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
    $tahun = siapkanTahunAktifUntukKas(2026);
    ['pos' => $pos] = tambahPosDivisiUntukKas($tahun['tahunAnggaran'], 'IT');
    $cfo = $tahun['cfo'];

    $asli = (new CatatKasKeluar)->handle($cfo, [
        'pos_anggaran_id' => $pos->id,
        'nominal' => 400_000,
        'tanggal' => '2025-05-01',
        'keterangan' => 'Kas keluar salah catat, bertanggal 2025',
    ]);

    // BuatTransaksiPembalik selalu memakai now() sebagai tanggal (hari ini = 2026).
    (new BuatTransaksiPembalik)->handle($cfo, $asli, 'Salah pos, dikoreksi');

    (new BukaPeriode)->handle($cfo, 2025);
    $idTahun2025 = TahunAnggaran::where('tahun', 2025)->value('id');
    $idTahun2026 = TahunAnggaran::where('tahun', 2026)->value('id');

    $this->actingAs($cfo);

    $page2025 = Livewire::test(LaporanKeuangan::class)->filterTable('tahun_anggaran', $idTahun2025);
    expect($page2025->instance()->getTotalKasKeluar())->toBe(400_000)
        ->and($page2025->instance()->getTotalKasMasuk())->toBe(0);

    $page2026 = Livewire::test(LaporanKeuangan::class)->filterTable('tahun_anggaran', $idTahun2026);
    expect($page2026->instance()->getTotalKasMasuk())->toBe(400_000)
        ->and($page2026->instance()->getTotalKasKeluar())->toBe(0);
});

it('TA-04 jumlah query total kas tidak bertambah seiring jumlah transaksi', function () {
    $tahun = siapkanTahunAktifUntukKas(2026);
    ['pos' => $pos] = tambahPosDivisiUntukKas($tahun['tahunAnggaran'], 'IT');
    $cfo = $tahun['cfo'];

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
