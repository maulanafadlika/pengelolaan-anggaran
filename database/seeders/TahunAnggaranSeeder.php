<?php

namespace Database\Seeders;

use App\Actions\Anggaran\AjukanKeCeo;
use App\Actions\Anggaran\BukaPeriode;
use App\Actions\Anggaran\KirimRab;
use App\Actions\Anggaran\SetujuiRab;
use App\Actions\Anggaran\TetapkanAnggaran;
use App\Enums\Peran;
use App\Enums\StatusRab;
use App\Models\AnggaranDivisi;
use App\Models\KategoriPos;
use App\Models\PosAnggaran;
use App\Models\User;
use Illuminate\Database\Seeder;

class TahunAnggaranSeeder extends Seeder
{
    public function run(): void
    {
        $cfo = User::whereHas('roles', fn ($q) => $q->where('name', Peran::Cfo->value))->firstOrFail();
        $ceo = User::whereHas('roles', fn ($q) => $q->where('name', Peran::Ceo->value))->firstOrFail();
        $kategoriAtk = KategoriPos::where('kode', 'ATK')->firstOrFail();

        $tahunAnggaran = (new BukaPeriode)->handle($cfo, (int) now()->format('Y'));

        $tahunAnggaran->anggaranDivisi()->get()->each(function (AnggaranDivisi $anggaranDivisi) use ($kategoriAtk, $cfo) {
            PosAnggaran::create([
                'anggaran_divisi_id' => $anggaranDivisi->id,
                'kategori_pos_id' => $kategoriAtk->id,
                'uraian' => 'Alat tulis dan kebutuhan kantor',
                'nominal' => 10_000_000,
            ]);

            $kadiv = User::where('divisi_id', $anggaranDivisi->divisi_id)
                ->whereHas('roles', fn ($q) => $q->where('name', Peran::KepalaDivisi->value))
                ->first();

            if ($kadiv) {
                (new KirimRab)->handle($kadiv, $anggaranDivisi);
            } else {
                $anggaranDivisi->status = StatusRab::Dikirim;
                $anggaranDivisi->save();
            }

            (new SetujuiRab)->handle($cfo, $anggaranDivisi->fresh());
        });

        $tahunAnggaran = (new AjukanKeCeo)->handle($cfo, $tahunAnggaran->fresh());
        (new TetapkanAnggaran)->handle($ceo, $tahunAnggaran);
    }
}
