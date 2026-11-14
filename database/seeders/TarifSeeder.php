<?php

namespace Database\Seeders;

use App\Models\Tarif;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Database\Seeder;

class TarifSeeder extends Seeder
{
    public function run(): void
    {
        $manajer = User::where('role', 'manajer')->first();

        if (!$manajer) {
            return;
        }

        $tarifAwal = [
            'Zona 1' => 8000,
            'Zona 2' => 12000,
            'Zona 3' => 20000,
        ];

        foreach ($tarifAwal as $namaZona => $harga) {
            $zona = Zona::where('nama_zona', $namaZona)->first();

            if (!$zona) {
                continue;
            }

            Tarif::firstOrCreate(
                [
                    'zona_id' => $zona->id,
                    'berlaku_mulai' => now()->toDateString(),
                ],
                [
                    'harga_per_kg' => $harga,
                    'berlaku_sampai' => null,
                    'created_by' => $manajer->id,
                ]
            );
        }
    }
}