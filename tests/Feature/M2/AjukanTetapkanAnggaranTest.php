<?php

use App\Actions\Anggaran\AjukanKeCeo;
use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Anggaran\KembalikanAnggaran;
use App\Actions\Anggaran\KirimRab;
use App\Actions\Anggaran\SetujuiRab;
use App\Actions\Anggaran\TetapkanAnggaran;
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

function siapkanDuaDivisiDenganRab(bool $keduaDisetujui): array
{
    $divisiA = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $divisiB = Divisi::create(['kode' => 'MKT', 'nama' => 'Marketing']);
    $kategori = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);

    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $ceo = User::factory()->create();
    $ceo->assignRole(Peran::Ceo->value);

    $kadivA = User::factory()->create(['divisi_id' => $divisiA->id]);
    $kadivA->assignRole(Peran::KepalaDivisi->value);

    $kadivB = User::factory()->create(['divisi_id' => $divisiB->id]);
    $kadivB->assignRole(Peran::KepalaDivisi->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, 2027);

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

    return compact('tahunAnggaran', 'cfo', 'ceo');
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

it('FR-11 selain ceo tidak dapat menetapkan anggaran', function () {
    $data = siapkanDuaDivisiDenganRab(keduaDisetujui: true);
    $tahunAnggaran = (new AjukanKeCeo)->handle($data['cfo'], $data['tahunAnggaran']->fresh());

    expect(fn () => (new TetapkanAnggaran)->handle($data['cfo'], $tahunAnggaran))
        ->toThrow(AuthorizationException::class);
});
