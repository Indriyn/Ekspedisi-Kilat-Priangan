<?php

namespace App\Services;

use App\Models\Paket;
use App\Models\RiwayatStatus;
use App\Models\Kurir;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaketStatusService
{
    // Menentukan status berikutnya yang diperbolehkan.
    private array $alurStatus = [
        'Diterima' => 'Transit',
        'Transit' => 'Dikirim',
    ];

    // Memeriksa apakah perubahan status diperbolehkan.
    public function validasiTransisi(
        string $statusSekarang,
        string $statusTujuan
    ): void {
        if (
            !isset($this->alurStatus[$statusSekarang]) ||
            $this->alurStatus[$statusSekarang] !== $statusTujuan
        ) {
            throw ValidationException::withMessages([
                'status_paket' => 'Perubahan status tidak sesuai dengan alur pengiriman.',
            ]);
        }
    }

    // Mengubah status paket dan menyimpan riwayatnya.
    public function ubahStatus(
        Paket $paket,
        string $statusTujuan,
        ?string $catatan,
        int $actorUserId
    ): void {

        DB::transaction(function () use (
            $paket,
            $statusTujuan,
            $catatan,
            $actorUserId
        ) {

            // Mengunci data paket selama proses perubahan.
            $paketTerkunci = Paket::whereKey($paket->id)
                ->lockForUpdate()
                ->firstOrFail();

            $statusSekarang = $paketTerkunci->status_paket;

            // Memastikan urutan status tidak dilompati.
            $this->validasiTransisi(
                $statusSekarang,
                $statusTujuan
            );

            // Memeriksa penugasan kurir sebelum status menjadi Dikirim.
            if ($statusTujuan === 'Dikirim') {

                $penugasanAktif = $paketTerkunci->penugasan()
                    ->whereNull('tanggal_selesai')
                    ->whereHas('kurir.user', function ($query) {
                        $query->where('is_active', true)
                            ->where('role', 'kurir');
                    })
                    ->first();

                if (!$penugasanAktif) {
                    throw ValidationException::withMessages([
                        'status_paket' => 'Paket belum memiliki penugasan kurir aktif. Silakan tugaskan kurir terlebih dahulu.',
                    ]);
                }

                // Mengunci data kurir sebelum memeriksa kapasitas.
                $kurir = Kurir::whereKey($penugasanAktif->kurir_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Menghitung paket Dikirim yang masih ditangani kurir.
                $jumlahPaketAktif = $kurir->penugasan()
                    ->whereNull('tanggal_selesai')
                    ->whereHas('paket', function ($query) {
                        $query->where('status_paket', 'Dikirim');
                    })
                    ->count();

                // Menolak pengiriman jika kurir sudah menangani 20 paket.
                if ($jumlahPaketAktif >= 20) {
                    throw ValidationException::withMessages([
                        'status_paket' => 'Kurir sudah menangani maksimal 20 paket Dikirim. Paket belum dapat dikirim.',
                    ]);
                }
            }

            // Memperbarui status paket.
            $paketTerkunci->update([
                'status_paket' => $statusTujuan,
            ]);

            // Mencatat perubahan ke riwayat status.
            RiwayatStatus::create([
                'paket_id' => $paketTerkunci->id,
                'actor_user_id' => $actorUserId,
                'status' => $statusTujuan,
                'catatan' => $catatan
                    ?: 'Status paket diubah menjadi ' . $statusTujuan . ' oleh Admin.',
                'created_at' => now(),
            ]);
        });
    }
}
