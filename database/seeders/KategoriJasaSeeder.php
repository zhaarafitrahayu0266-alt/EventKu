<?php

namespace Database\Seeders;
use App\Models\KategoriJasa;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class KategoriJasaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['MUA', 'Catering', 'Fotografi', 'MC & Hiburan'] as $nama) {
            KategoriJasa::firstOrCreate(
                ['nama_kategori' => $nama],
                ['status_aktif' => true]
            );
        }
    }
}
