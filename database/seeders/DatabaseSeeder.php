<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Semua seeder aman dijalankan berulang kali.
     */
    public function run(): void
    {
        $this->call([
            UnitSeeder::class,
            BulanSeeder::class,
            KategoriSeeder::class,
            SubKategoriSeeder::class,
            KategoriBiayaSeeder::class,
            KategoriIuranSeeder::class,
            KategoriKapitasiSeeder::class,
            AkunLokalSeeder::class,
        ]);
    }
}
