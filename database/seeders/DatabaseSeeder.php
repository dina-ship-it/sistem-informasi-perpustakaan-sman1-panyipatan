<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            BukuSeeder::class,        // seeder kategori (jika terpisah) harus sebelum ini
            PeminjamanSeeder::class,  // setelah User & Buku
            DendaSeeder::class,       // setelah Buku (denda mengambil data buku)
        ]);
    }
}