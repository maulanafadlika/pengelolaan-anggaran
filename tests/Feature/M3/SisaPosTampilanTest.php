<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Pengajuan\AjukanPengajuan;
use App\Actions\Pengajuan\SetujuiPengajuan;
use App\Enums\JenisPengajuan;
use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Enums\StatusTahunAnggaran;
use App\Filament\Resources\Pengajuans\Pages\ViewPengajuan;
use App\Models\AnggaranDivisi;
use App\Models\Divisi;
use App\Models\KategoriPos;
use App\Models\PosAnggaran;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

function siapkanPengajuanUntukTampilanSisa(int $nominalPos, int $nominalPengajuan, string $kodeUnik = 'IT', ?int $tahun = null): array
{
    $divisi = Divisi::create(['kode' => $kodeUnik, 'nama' => 'Teknologi Informasi']);
    $kategori = KategoriPos::create(['kode' => 'ATK-'.$kodeUnik, 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);
    $ceo = User::factory()->create();
    $ceo->assignRole(Peran::Ceo->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, $tahun ?? (int) now()->format('Y'));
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

    return compact('divisi', 'posAnggaran', 'staf', 'kadiv', 'cfo', 'ceo', 'pengajuan');
}

it('TA-02 cfo dan ceo melihat sisa pos dengan nilai benar, staf dan kadiv tidak melihatnya', function () {
    $data = siapkanPengajuanUntukTampilanSisa(nominalPos: 10_000_000, nominalPengajuan: 300_000);
    $sisaPos = $data['posAnggaran']->sisa();

    foreach (['cfo', 'ceo'] as $peranTampil) {
        Auth::login($data[$peranTampil]);
        $html = Livewire::test(ViewPengajuan::class, ['record' => $data['pengajuan']->getRouteKey()])->html();

        expect($html)->toContain('Sisa Pos')
            ->and($html)->toContain(number_format($sisaPos, 0, ',', '.'));
    }

    foreach (['staf', 'kadiv'] as $peranSembunyi) {
        Auth::login($data[$peranSembunyi]);
        $html = Livewire::test(ViewPengajuan::class, ['record' => $data['pengajuan']->getRouteKey()])->html();

        expect($html)->not->toContain('Sisa Pos');
    }
});

it('TA-02 aksi cairkan nonaktif bila nominal melebihi sisa pos, aktif bila tidak', function () {
    $sisaCukup = siapkanPengajuanUntukTampilanSisa(nominalPos: 1_000_000, nominalPengajuan: 300_000, kodeUnik: 'IT1', tahun: 2031);
    $sisaKurang = siapkanPengajuanUntukTampilanSisa(nominalPos: 200_000, nominalPengajuan: 300_000, kodeUnik: 'IT2', tahun: 2032);

    Auth::login($sisaCukup['cfo']);
    $aksiAktif = Livewire::test(ViewPengajuan::class, ['record' => $sisaCukup['pengajuan']->getRouteKey()])
        ->instance()->getAction('cairkan');
    expect($aksiAktif->isDisabled())->toBeFalse()
        ->and($aksiAktif->getTooltip())->toBeNull();

    Auth::login($sisaKurang['cfo']);
    $aksiNonaktif = Livewire::test(ViewPengajuan::class, ['record' => $sisaKurang['pengajuan']->getRouteKey()])
        ->instance()->getAction('cairkan');
    expect($aksiNonaktif->isDisabled())->toBeTrue()
        ->and($aksiNonaktif->getTooltip())->toContain('Melebihi sisa pos anggaran')
        ->and($aksiNonaktif->getTooltip())->toContain('200.000');
});
