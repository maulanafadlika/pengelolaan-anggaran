<?php

namespace Database\Seeders;

use App\Models\Divisi;
use Illuminate\Database\Seeder;

class DivisiSeeder extends Seeder
{
    public function run(): void
    {
        $divisi = [
            ['kode' => 'IT', 'nama' => 'Teknologi Informasi'],
            ['kode' => 'MKT', 'nama' => 'Marketing'],
            ['kode' => 'OPS', 'nama' => 'Operasional'],
        ];

        foreach ($divisi as $item) {
            Divisi::firstOrCreate(['kode' => $item['kode']], $item);
        }
    }
}
