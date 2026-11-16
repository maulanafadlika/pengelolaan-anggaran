<?php

namespace Database\Seeders;

use App\Models\KategoriPos;
use Illuminate\Database\Seeder;

class KategoriPosSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = [
            ['kode' => 'ATK', 'nama' => 'Alat Tulis Kantor'],
            ['kode' => 'TRANSPORT', 'nama' => 'Transportasi'],
            ['kode' => 'KONSUMSI', 'nama' => 'Konsumsi'],
            ['kode' => 'PERJALANAN', 'nama' => 'Perjalanan Dinas'],
            ['kode' => 'OPERASIONAL', 'nama' => 'Operasional Kantor'],
        ];

        foreach ($kategori as $item) {
            KategoriPos::firstOrCreate(['kode' => $item['kode']], $item);
        }
    }
}
