<?php

namespace Database\Seeders;

use App\Models\Zona;
use Illuminate\Database\Seeder;

class ZonaSeeder extends Seeder
{
    public function run(): void
    {
        $dataZona = [
            [
                'nama_zona' => 'Zona 1',
                'keterangan' => 'Bandung Raya',
            ],
            [
                'nama_zona' => 'Zona 2',
                'keterangan' => 'Wilayah Jawa Barat lainnya',
            ],
            [
                'nama_zona' => 'Zona 3',
                'keterangan' => 'Wilayah di luar Jawa Barat',
            ],
        ];

        foreach ($dataZona as $zona) {
            Zona::firstOrCreate(
                ['nama_zona' => $zona['nama_zona']],
                ['keterangan' => $zona['keterangan']]
            );
        }
    }
}