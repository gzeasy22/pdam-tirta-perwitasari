<?php

namespace Database\Seeders;

use App\Models\Cabang;
use Illuminate\Database\Seeder;

class CabangSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Kec. Bagelen',
            'Kec. Banyuurip',
            'Kec. Bayan',
            'Kec. Bener',
            'Kec. Butuh',
            'Kec. Gebang',
            'Kec. Grabag',
            'Kec. Kemiri',
            'Kec. Kutoarjo',
            'Kec. Loano',
            'Kec. Pituruh',
            'Kec. Purwodadi',
            'Kec. Purworejo',
        ];

        foreach ($names as $name) {
            Cabang::firstOrCreate(['nama_cabang' => $name]);
        }
    }
}
