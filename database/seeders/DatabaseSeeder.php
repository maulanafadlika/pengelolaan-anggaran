<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Peran (Staf/Kepala Divisi/CFO/CEO/Admin IT) adalah bagian struktural RBAC,
        // bukan data contoh — aman dan perlu dijalankan di lingkungan mana pun.
        $this->call(RoleSeeder::class);

        // Akun bersandi "password", divisi/kategori contoh, dan seluruh data uji
        // (anggaran, pengajuan, kas) di bawah ini murni untuk mencoba aplikasi secara
        // lokal — tidak boleh pernah dijalankan ke database production sungguhan.
        if (! app()->environment('local')) {
            return;
        }

        $this->call([
            DivisiSeeder::class,
            KategoriPosSeeder::class,
            UserSeeder::class,
            TahunAnggaranSeeder::class,
            TransaksiKasSeeder::class,
        ]);
    }
}
