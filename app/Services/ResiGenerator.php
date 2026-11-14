<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ResiGenerator
{
    public function generate(): string
    {
        return DB::transaction(function () {

            // Mengambil tanggal saat ini sesuai timezone aplikasi.
            $tanggal = now()->toDateString();

            // Membuat data nomor urut untuk tanggal ini jika belum ada.
            DB::table('daily_tracking_sequences')->insertOrIgnore([
                'tanggal' => $tanggal,
                'nomor_terakhir' => 0,
            ]);

            // Mengunci baris tanggal ini agar nomor urut
            // tidak bertabrakan saat beberapa paket dibuat bersamaan.
            $sequence = DB::table('daily_tracking_sequences')
                ->where('tanggal', $tanggal)
                ->lockForUpdate()
                ->first();

            // Menambah nomor urut.
            $nomorBaru = $sequence->nomor_terakhir + 1;

            // Memperbarui nomor urut terakhir.
            DB::table('daily_tracking_sequences')
                ->where('tanggal', $tanggal)
                ->update([
                    'nomor_terakhir' => $nomorBaru,
                ]);

            // Membuat format nomor resi.
            return 'PKE-' . now()->format('ymd') . '-' .
                str_pad($nomorBaru, 4, '0', STR_PAD_LEFT);
        });
    }
}