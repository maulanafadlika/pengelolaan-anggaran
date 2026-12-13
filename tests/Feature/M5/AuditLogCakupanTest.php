<?php

use App\Actions\Anggaran\BukaPeriode;
use App\Enums\Peran;
use App\Filament\Resources\AnggaranDivisis\Pages\EditAnggaranDivisi;
use App\Filament\Resources\Divisis\Pages\CreateDivisi;
use App\Filament\Resources\Divisis\Pages\EditDivisi;
use App\Filament\Resources\KategoriPos\Pages\CreateKategoriPos;
use App\Filament\Resources\KategoriPos\Pages\EditKategoriPos;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Activity;
use App\Models\AnggaranDivisi;
use App\Models\Divisi;
use App\Models\KategoriPos;
use App\Models\PosAnggaran;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (Peran::cases() as $peran) {
        Role::findOrCreate($peran->value);
    }
});

it('FR-29 admin it membuat akun tercatat dengan data baru tanpa password', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Peran::AdminIt->value);
    $this->actingAs($admin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Staf Baru',
            'email' => 'staf.baru@bridgepro.test',
            'password' => 'password',
            'peran' => Peran::AdminIt->value,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $log = Activity::where('event', 'created')->whereHasMorph('subject', [User::class])->latest('id')->first();

    expect($log)->not->toBeNull();
    expect($log->properties['attributes']['email'])->toBe('staf.baru@bridgepro.test');
    expect($log->properties['attributes'])->not->toHaveKey('password');
    expect($log->properties['old'])->not->toHaveKey('password');
});

it('FR-29 admin it mengubah akun termasuk menonaktifkan tercatat dengan data lama dan baru', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Peran::AdminIt->value);
    $this->actingAs($admin);

    $divisi = Divisi::create(['kode' => 'FIN', 'nama' => 'Keuangan']);
    $staf = User::factory()->create(['name' => 'Staf Lama', 'is_active' => true, 'divisi_id' => $divisi->id]);
    $staf->assignRole(Peran::Staf->value);

    Livewire::test(EditUser::class, ['record' => $staf->id])
        ->fillForm(['name' => 'Staf Lama Dinonaktifkan', 'is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    $log = Activity::where('event', 'updated')->whereHasMorph('subject', [User::class], fn ($q) => $q->whereKey($staf->id))->latest('id')->first();

    expect($log)->not->toBeNull();
    expect($log->properties['old']['is_active'])->toBeTrue();
    expect($log->properties['attributes']['is_active'])->toBeFalse();
    expect($log->properties['attributes'])->not->toHaveKey('password');
});

it('FR-29 admin it membuat dan mengubah divisi tercatat dengan data lama dan baru', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Peran::AdminIt->value);
    $this->actingAs($admin);

    Livewire::test(CreateDivisi::class)
        ->fillForm(['kode' => 'HRD', 'nama' => 'Sumber Daya Manusia', 'is_active' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $divisi = Divisi::where('kode', 'HRD')->firstOrFail();
    $logBuat = Activity::where('event', 'created')->whereHasMorph('subject', [Divisi::class], fn ($q) => $q->whereKey($divisi->id))->first();
    expect($logBuat)->not->toBeNull();
    expect($logBuat->properties['attributes']['nama'])->toBe('Sumber Daya Manusia');

    Livewire::test(EditDivisi::class, ['record' => $divisi->id])
        ->fillForm(['nama' => 'HR & GA'])
        ->call('save')
        ->assertHasNoFormErrors();

    $logUbah = Activity::where('event', 'updated')->whereHasMorph('subject', [Divisi::class], fn ($q) => $q->whereKey($divisi->id))->first();
    expect($logUbah)->not->toBeNull();
    expect($logUbah->properties['old']['nama'])->toBe('Sumber Daya Manusia');
    expect($logUbah->properties['attributes']['nama'])->toBe('HR & GA');
});

it('FR-29 admin it membuat dan mengubah kategori pos tercatat dengan data lama dan baru', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Peran::AdminIt->value);
    $this->actingAs($admin);

    Livewire::test(CreateKategoriPos::class)
        ->fillForm(['kode' => 'LIS', 'nama' => 'Listrik', 'is_active' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $kategori = KategoriPos::where('kode', 'LIS')->firstOrFail();
    $logBuat = Activity::where('event', 'created')->whereHasMorph('subject', [KategoriPos::class], fn ($q) => $q->whereKey($kategori->id))->first();
    expect($logBuat)->not->toBeNull();

    Livewire::test(EditKategoriPos::class, ['record' => $kategori->id])
        ->fillForm(['nama' => 'Listrik & Air'])
        ->call('save')
        ->assertHasNoFormErrors();

    $logUbah = Activity::where('event', 'updated')->whereHasMorph('subject', [KategoriPos::class], fn ($q) => $q->whereKey($kategori->id))->first();
    expect($logUbah)->not->toBeNull();
    expect($logUbah->properties['old']['nama'])->toBe('Listrik');
    expect($logUbah->properties['attributes']['nama'])->toBe('Listrik & Air');
});

it('FR-29 kadiv menambah, mengubah, dan menghapus baris pos rab lewat form edit tercatat', function () {
    $cfo = User::factory()->create();
    $cfo->assignRole(Peran::Cfo->value);

    $divisi = Divisi::create(['kode' => 'IT', 'nama' => 'Teknologi Informasi']);
    $kategoriAtk = KategoriPos::create(['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor']);
    $kategoriKonsumsi = KategoriPos::create(['kode' => 'KONSUMSI', 'nama' => 'Konsumsi']);

    $kadiv = User::factory()->create(['divisi_id' => $divisi->id]);
    $kadiv->assignRole(Peran::KepalaDivisi->value);

    $tahunAnggaran = (new BukaPeriode)->handle($cfo, (int) now()->format('Y'));
    $anggaranDivisi = $tahunAnggaran->anggaranDivisi()->where('divisi_id', $divisi->id)->firstOrFail();

    $posAtk = PosAnggaran::create([
        'anggaran_divisi_id' => $anggaranDivisi->id,
        'kategori_pos_id' => $kategoriAtk->id,
        'uraian' => 'ATK bulanan',
        'nominal' => 1_000_000,
    ]);

    $this->actingAs($kadiv);

    // Muat form dulu supaya kunci item repeater untuk baris ATK yang sudah ada
    // ikut ke-generate seperti saat dipakai sungguhan, baru tambah satu baris baru.
    $halaman = Livewire::test(EditAnggaranDivisi::class, ['record' => $anggaranDivisi->id]);
    $kunciAtk = array_key_first($halaman->get('data.posAnggaran'));

    $halaman->fillForm([
        'posAnggaran' => [
            $kunciAtk => [
                'kategori_pos_id' => $kategoriAtk->id,
                'uraian' => 'ATK bulanan direvisi',
                'nominal' => 1_200_000,
            ],
            'baris_baru' => [
                'kategori_pos_id' => $kategoriKonsumsi->id,
                'uraian' => 'Konsumsi rapat',
                'nominal' => 500_000,
            ],
        ],
    ])
        ->call('save')
        ->assertHasNoFormErrors();

    $log = Activity::where('event', 'ubah_pos_rab')
        ->whereHasMorph('subject', [AnggaranDivisi::class], fn ($q) => $q->whereKey($anggaranDivisi->id))
        ->latest('id')->first();

    expect($log)->not->toBeNull();
    expect($log->properties['diubah'][$posAtk->id]['old']['uraian'])->toBe('ATK bulanan');
    expect($log->properties['diubah'][$posAtk->id]['new']['uraian'])->toBe('ATK bulanan direvisi');
    expect($log->properties['ditambah'])->toHaveCount(1);

    $idPosBaru = array_key_first($log->properties['ditambah']);

    Livewire::test(EditAnggaranDivisi::class, ['record' => $anggaranDivisi->id])
        ->callAction(TestAction::make('delete')->schemaComponent('posAnggaran')->arguments(['item' => "record-{$idPosBaru}"]))
        ->call('save')
        ->assertHasNoFormErrors();

    $logHapus = Activity::where('event', 'ubah_pos_rab')
        ->whereHasMorph('subject', [AnggaranDivisi::class], fn ($q) => $q->whereKey($anggaranDivisi->id))
        ->latest('id')->first();

    expect($logHapus)->not->toBeNull();
    expect($logHapus->properties['dihapus'])->toHaveKey((string) $idPosBaru);
    expect(PosAnggaran::whereKey($idPosBaru)->exists())->toBeFalse();
});
