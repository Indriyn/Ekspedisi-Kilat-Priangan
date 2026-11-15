<?php

namespace App\Services;

use App\Models\Tarif;
use Illuminate\Validation\ValidationException;

class PaketCalculationService
{
    // Menghitung berat tagih paket.
    public function hitungBeratTagih($beratAktual): int
    {
        return max(1, (int) ceil((float) $beratAktual));
    }

    // Mengambil tarif zona yang sedang berlaku.
    public function ambilTarifAktif(int $zonaId): Tarif
    {
        $tanggalHariIni = now()->toDateString();

        $tarif = Tarif::where('zona_id', $zonaId)
            ->whereDate('berlaku_mulai', '<=', $tanggalHariIni)
            ->where(function ($query) use ($tanggalHariIni) {
                $query->whereNull('berlaku_sampai')
                    ->orWhereDate('berlaku_sampai', '>=', $tanggalHariIni);
            })
            ->orderByDesc('berlaku_mulai')
            ->first();

        if (!$tarif) {
            throw ValidationException::withMessages([
                'zona_id' => 'Tarif untuk zona ini belum tersedia atau belum berlaku.',
            ]);
        }

        return $tarif;
    }

    // Menghitung ongkir berdasarkan berat dan jenis layanan.
    public function hitungOngkir(
        int $beratTagih,
        int $tarifPerKg,
        string $jenisLayanan
    ): int {
        $ongkirReguler = $beratTagih * $tarifPerKg;

        if ($jenisLayanan === 'Express') {
            return (int) ceil($ongkirReguler * 1.5);
        }

        return $ongkirReguler;
    }

    // Menghitung biaya COD.
    public function hitungBiayaCod(
        bool $isCod,
        int $nilaiCod
    ): int {
        if (!$isCod) {
            return 0;
        }

        $biayaCod = (int) ceil($nilaiCod * 0.02);

        return max(2000, $biayaCod);
    }

    // Menghitung seluruh biaya paket.
    public function hitung(array $data): array
    {
        $tarif = $this->ambilTarifAktif(
            (int) $data['zona_id']
        );

        $beratTagih = $this->hitungBeratTagih(
            $data['berat_aktual']
        );

        $tarifPerKg = (int) $tarif->harga_per_kg;

        $ongkir = $this->hitungOngkir(
            $beratTagih,
            $tarifPerKg,
            $data['jenis_layanan']
        );

        $isCod = $data['is_cod'] === '1';

        $nilaiCod = $isCod
            ? (int) $data['nilai_cod']
            : 0;

        $biayaCod = $this->hitungBiayaCod(
            $isCod,
            $nilaiCod
        );

        $totalBiaya = $ongkir + $biayaCod;

        return [
            'zona_id' => (int) $data['zona_id'],
            'tarif_id' => $tarif->id,
            'tarif_per_kg' => $tarifPerKg,
            'berat_aktual' => (float) $data['berat_aktual'],
            'berat_tagih' => $beratTagih,
            'jenis_layanan' => $data['jenis_layanan'],
            'ongkir' => $ongkir,
            'is_cod' => $isCod,
            'nilai_cod' => $nilaiCod,
            'biaya_cod' => $biayaCod,
            'total_biaya' => $totalBiaya,
        ];
    }
}