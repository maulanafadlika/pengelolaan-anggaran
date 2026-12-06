<?php

use App\Actions\Anggaran\AjukanKeCeo;
use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Anggaran\KembalikanAnggaran;
use App\Actions\Anggaran\KirimRab;
use App\Actions\Anggaran\SetujuiRab;
use App\Actions\Anggaran\TetapkanAnggaran;
use App\Actions\Anggaran\TutupTahun;
use App\Actions\Pengajuan\AjukanPengajuan;
use App\Enums\Peran;
use App\Enums\StatusTahunAnggaran;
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

function siapkanDuaDivisiDenganRab(bool $keduaDisetujui, int $tahun = 2027, ?array $akun = null): array
{
    $divisiA = Divisi::firstOrCreate(['kode' => 'IT'], ['nama' => 'Teknologi Informasi']);
    $divisiB = Divisi::firstOrCreate(['kode' => 'MKT'], ['nama' => 'Marketing']);
    $kategori = KategoriPos::firstOrCreate(['kode' => 'ATK'], ['nama' => 'Alat Tulis Kantor']);

    $cfo = $akun['cfo'] ?? tap(User::factory()->create(), fn ($u) => $u->assignRole(Peran::Cfo->value));
    $ceo = $akun['ceo'] ?? tap(User::factory()->create(), fn ($u) => $u->assignRole(Peran::Ceo->value));

    $kadivA = $akun['kadivA'] ?? tap(
        User::factory()->create(['divisi_id' => $divisiA->id]),
        fn ($u) => $u->assignRole(Peran::KepalaDivisi->value),
    );
    $kadivB = $akun['kadivB'] ?? tap(
        User::factory()->create(['divisi_id' => $divisiB->id]),
        fn ($u) => $u->assignRole(Peran::KepalaDivisi->value),
    );

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, $tahun);

    $anggaranA = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisiA->id)->first();
    $anggaranB = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisiB->id)->first();

    foreach ([[$anggaranA, $kadivA], [$anggaranB, $kadivB]] as [$anggaran, $kadiv]) {
        PosAnggaran::create([
            'anggaran_divisi_id' => $anggaran->id,
            'kategori_pos_id' => $kategori->id,
            'uraian' => 'Pos',
            'nominal' => 1_000_000,
        ]);
        (new KirimRab)->handle($kadiv, $anggaran);
    }

    (new SetujuiRab)->handle($cfo, $anggaranA->fresh());

    if ($keduaDisetujui) {
        (new SetujuiRab)->handle($cfo, $anggaranB->fresh());
    }

    return compact('tahunAnggaran', 'cfo', 'ceo', 'kadivA', 'kadivB');
}

it('FR-10 cfo dapat mengajukan ke ceo hanya jika semua rab divisi disetujui', function () {
    $data = siapkanDuaDivisiDenganRab(keduaDisetujui: true);

    $hasil = (new AjukanKeCeo)->handle($data['cfo'], $data['tahunAnggaran']->fresh());

    expect($hasil->status)->toBe(StatusTahunAnggaran::Diajukan);
});

it('FR-10 cfo tidak dapat mengajukan ke ceo jika masih ada rab yang belum disetujui', function () {
    $data = siapkanDuaDivisiDenganRab(keduaDisetujui: false);

    expect(fn () => (new AjukanKeCeo)->handle($data['cfo'], $data['tahunAnggaran']->fresh()))
        ->toThrow(ValidationException::class);
});

it('FR-11 ceo dapat menetapkan anggaran yang sudah diajukan', function () {
    $data = siapkanDuaDivisiDenganRab(keduaDisetujui: true);
    $tahunAnggaran = (new AjukanKeCeo)->handle($data['cfo'], $data['tahunAnggaran']->fresh());

    $hasil = (new TetapkanAnggaran)->handle($data['ceo'], $tahunAnggaran);

    expect($hasil->status)->toBe(StatusTahunAnggaran::Aktif);
    expect($hasil->ditetapkan_oleh)->toBe($data['ceo']->id);
    expect($hasil->ditetapkan_at)->not->toBeNull();
});

it('FR-11 ceo dapat mengembalikan anggaran dengan catatan wajib', function () {
    $data = siapkanDuaDivisiDenganRab(keduaDisetujui: true);
    $tahunAnggaran = (new AjukanKeCeo)->handle($data['cfo'], $data['tahunAnggaran']->fresh());

    $hasil = (new KembalikanAnggaran)->handle($data['ceo'], $tahunAnggaran, 'Perlu revisi total anggaran divisi.');

    expect($hasil->status)->toBe(StatusTahunAnggaran::Penyusunan);
    expect($hasil->catatanRevisi()->count())->toBe(1);
});

it('FR-11 pengembalian anggaran wajib menyertakan catatan', function () {
    $data = siapkanDuaDivisiDenganRab(keduaDisetujui: true);
    $tahunAnggaran = (new AjukanKeCeo)->handle($data['cfo'], $data['tahunAnggaran']->fresh());

    expect(fn () => (new KembalikanAnggaran)->handle($data['ceo'], $tahunAnggaran, ''))
        ->toThrow(ValidationException::class);
});

it('FR-11 ceo tidak dapat menetapkan anggaran jika masih ada tahun lain yang aktif', function () {
    $dataPertama = siapkanDuaDivisiDenganRab(keduaDisetujui: true, tahun: 2026);
    $tahunPertama = (new AjukanKeCeo)->handle($dataPertama['cfo'], $dataPertama['tahunAnggaran']->fresh());
    (new TetapkanAnggaran)->handle($dataPertama['ceo'], $tahunPertama);

    $akun = ['cfo' => $dataPertama['cfo'], 'ceo' => $dataPertama['ceo'], 'kadivA' => $dataPertama['kadivA'], 'kadivB' => $dataPertama['kadivB']];
    $dataKedua = siapkanDuaDivisiDenganRab(keduaDisetujui: true, tahun: 2027, akun: $akun);
    $tahunKedua = (new AjukanKeCeo)->handle($dataKedua['cfo'], $dataKedua['tahunAnggaran']->fresh());

    expect(fn () => (new TetapkanAnggaran)->handle($dataKedua['ceo'], $tahunKedua))
        ->toThrow(ValidationException::class);

    expect($tahunKedua->fresh()->status)->toBe(StatusTahunAnggaran::Diajukan);
});

it('ceo dapat menutup tahun aktif, sehingga tahun berikutnya bisa ditetapkan', function () {
    $dataPertama = siapkanDuaDivisiDenganRab(keduaDisetujui: true, tahun: 2026);
    $tahunPertama = (new AjukanKeCeo)->handle($dataPertama['cfo'], $dataPertama['tahunAnggaran']->fresh());
    (new TetapkanAnggaran)->handle($dataPertama['ceo'], $tahunPertama);

    $akun = ['cfo' => $dataPertama['cfo'], 'ceo' => $dataPertama['ceo'], 'kadivA' => $dataPertama['kadivA'], 'kadivB' => $dataPertama['kadivB']];
    $dataKedua = siapkanDuaDivisiDenganRab(keduaDisetujui: true, tahun: 2027, akun: $akun);
    $tahunKedua = (new AjukanKeCeo)->handle($dataKedua['cfo'], $dataKedua['tahunAnggaran']->fresh());

    $tahunPertamaTertutup = (new TutupTahun)->handle($dataPertama['ceo'], $tahunPertama->fresh());
    expect($tahunPertamaTertutup->status)->toBe(StatusTahunAnggaran::Selesai);

    $tahunKeduaAktif = (new TetapkanAnggaran)->handle($dataKedua['ceo'], $tahunKedua->fresh());
    expect($tahunKeduaAktif->status)->toBe(StatusTahunAnggaran::Aktif);
});

it('ceo tidak dapat menutup tahun jika masih ada pengajuan yang menggantung', function () {
    $data = siapkanDuaDivisiDenganRab(keduaDisetujui: true, tahun: 2026);
    $tahunAnggaran = (new AjukanKeCeo)->handle($data['cfo'], $data['tahunAnggaran']->fresh());
    $tahunAnggaran = (new TetapkanAnggaran)->handle($data['ceo'], $tahunAnggaran);

    $posA = $data['tahunAnggaran']->fresh()->anggaranDivisi()->where('divisi_id', $data['kadivA']->divisi_id)->first()->posAnggaran()->first();

    $staf = User::factory()->create(['divisi_id' => $data['kadivA']->divisi_id]);
    $staf->assignRole(Peran::Staf->value);

    (new AjukanPengajuan)->handle($staf, [
        'jenis' => 'permintaan_dana',
        'pos_anggaran_id' => $posA->id,
        'nominal' => 100_000,
        'tanggal_transaksi' => now()->toDateString(),
        'keterangan' => 'Pengajuan yang sengaja dibiarkan menggantung untuk uji tutup tahun.',
    ]);

    expect(fn () => (new TutupTahun)->handle($data['ceo'], $tahunAnggaran->fresh()))
        ->toThrow(ValidationException::class);

    expect($tahunAnggaran->fresh()->status)->toBe(StatusTahunAnggaran::Aktif);
});

it('selain ceo tidak dapat menutup tahun aktif', function () {
    $data = siapkanDuaDivisiDenganRab(keduaDisetujui: true, tahun: 2026);
    $tahunAnggaran = (new AjukanKeCeo)->handle($data['cfo'], $data['tahunAnggaran']->fresh());
    $tahunAnggaran = (new TetapkanAnggaran)->handle($data['ceo'], $tahunAnggaran);

    expect(fn () => (new TutupTahun)->handle($data['cfo'], $tahunAnggaran))
        ->toThrow(AuthorizationException::class);
});

it('FR-11 selain ceo tidak dapat menetapkan anggaran', function () {
    $data = siapkanDuaDivisiDenganRab(keduaDisetujui: true);
    $tahunAnggaran = (new AjukanKeCeo)->handle($data['cfo'], $data['tahunAnggaran']->fresh());

    expect(fn () => (new TetapkanAnggaran)->handle($data['cfo'], $tahunAnggaran))
        ->toThrow(AuthorizationException::class);
});
