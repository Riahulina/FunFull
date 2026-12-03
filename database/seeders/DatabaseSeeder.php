<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate --seed  → data demo Funfull (akun, toko, menu, pesanan, ulasan).
     * Jangan jalankan di database produksi.
     */
    public function run(): void
    {
        $this->call(FunfullDemoSeeder::class);
    }
}
