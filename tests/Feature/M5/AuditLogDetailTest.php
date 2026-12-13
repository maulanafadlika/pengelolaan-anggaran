<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Pengajuan\AjukanPengajuan;
use App\Actions\Pengajuan\SetujuiPengajuan;
use App\Actions\Pengajuan\TolakPengajuan;
use App\Enums\JenisPengajuan;
use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Enums\StatusTahunAnggaran;
use App\Filament\Pages\AuditLog;
use App\Models\Activity;
use App\Models\AnggaranDivisi;
use App\Models\Divisi;
use App\Models\KategoriPos;
use App\Models\PosAnggaran;
use App\Models\User;
use App\Services\FormatPerubahanAudit;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

function siapkanPengajuanUntukAuditLog(): array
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
        'nominal' => 300_000,
        'tanggal_transaksi' => now()->toDateString(),
        'keterangan' => 'Dana operasional pembelian ATK',
    ], []);

    return compact('divisi', 'posAnggaran', 'staf', 'kadiv', 'cfo', 'pengajuan');
}

function renderDetailAuditLog(Activity $activity): string
{
    return view('filament.pages.audit-log-detail', [
        'activity' => $activity,
        'perubahan' => FormatPerubahanAudit::perubahan($activity),
        'propertiTambahan' => FormatPerubahanAudit::propertiTambahan($activity),
    ])->render();
}

it('TA-05 detail audit log menampilkan kolom status dengan data lama dan data baru', function () {
    $data = siapkanPengajuanUntukAuditLog();
    (new SetujuiPengajuan)->handle($data['kadiv'], $data['pengajuan']);

    $activity = Activity::where('event', 'setujui_pengajuan')->latest()->first();
    $html = renderDetailAuditLog($activity);

    expect($html)->toContain('Status')
        ->and($html)->toContain('Menunggu Kadiv')
        ->and($html)->toContain('Menunggu CFO');
});

it('TA-05 event khusus (tolak pengajuan) menampilkan properti alasan di detail audit log', function () {
    $data = siapkanPengajuanUntukAuditLog();
    (new TolakPengajuan)->handle($data['kadiv'], $data['pengajuan'], 'Keterangan pengajuan kurang lengkap');

    $activity = Activity::where('event', 'tolak_pengajuan')->latest()->first();
    $html = renderDetailAuditLog($activity);

    expect($html)->toContain('Keterangan pengajuan kurang lengkap');
});

it('TA-05 halaman audit log tidak punya aksi ubah, hapus, atau aksi massal', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $this->actingAs($cfo);
    $halaman = Livewire::test(AuditLog::class);
    $table = $halaman->instance()->getTable();

    $namaAksiBaris = array_map(fn ($aksi) => $aksi->getName(), $table->getRecordActions());

    expect($table->getBulkActions())->toBeEmpty()
        ->and($namaAksiBaris)->toBe(['detail']);
});
