<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $divisiIt = Divisi::where('kode', 'IT')->first();
        $divisiMkt = Divisi::where('kode', 'MKT')->first();
        $divisiOps = Divisi::where('kode', 'OPS')->first();

        $akun = [
            ['peran' => Peran::Staf, 'nama' => 'Staf IT', 'email' => 'staf@bridgepro.test', 'divisi_id' => $divisiIt?->id],
            ['peran' => Peran::KepalaDivisi, 'nama' => 'Kepala Divisi IT', 'email' => 'kadiv@bridgepro.test', 'divisi_id' => $divisiIt?->id],
            ['peran' => Peran::Staf, 'nama' => 'Staf Marketing', 'email' => 'staf.mkt@bridgepro.test', 'divisi_id' => $divisiMkt?->id],
            ['peran' => Peran::KepalaDivisi, 'nama' => 'Kepala Divisi Marketing', 'email' => 'kadiv.mkt@bridgepro.test', 'divisi_id' => $divisiMkt?->id],
            ['peran' => Peran::Staf, 'nama' => 'Staf Operasional', 'email' => 'staf.ops@bridgepro.test', 'divisi_id' => $divisiOps?->id],
            ['peran' => Peran::KepalaDivisi, 'nama' => 'Kepala Divisi Operasional', 'email' => 'kadiv.ops@bridgepro.test', 'divisi_id' => $divisiOps?->id],
            ['peran' => Peran::Cfo, 'nama' => 'CFO', 'email' => 'cfo@bridgepro.test', 'divisi_id' => null],
            ['peran' => Peran::Ceo, 'nama' => 'CEO', 'email' => 'ceo@bridgepro.test', 'divisi_id' => null],
            ['peran' => Peran::AdminIt, 'nama' => 'Admin IT', 'email' => 'admin@bridgepro.test', 'divisi_id' => null],
        ];

        foreach ($akun as $item) {
            $user = User::firstOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['nama'],
                    'password' => 'password',
                    'divisi_id' => $item['divisi_id'],
                    'is_active' => true,
                ],
            );

            $user->syncRoles([$item['peran']->value]);
        }
    }
}
