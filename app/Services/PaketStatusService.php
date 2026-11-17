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

    public function validasiTransisi($statusSekarang, $statusTujuan): void
    {
        // Status final tidak boleh diubah kembali.
        if (in_array($statusSekarang, ['Terkirim', 'Retur'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'status_paket' => 'Paket sudah berstatus final dan tidak dapat diubah kembali.',
            ]);
        }

        // Urutan perubahan status yang diperbolehkan.
        $alurStatus = [
            'Diterima' => 'Transit',
            'Transit' => 'Dikirim',
        ];

        if (
            !isset($alurStatus[$statusSekarang]) ||
            $alurStatus[$statusSekarang] !== $statusTujuan
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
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
            $paketTerkunci = Paket::whereKey($paket->id)
                ->lockForUpdate()
                ->firstOrFail();

            $statusSekarang = $paketTerkunci->status_paket;

            $this->validasiTransisi(
                $statusSekarang,
                $statusTujuan
            );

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

                $kurir = Kurir::whereKey($penugasanAktif->kurir_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $jumlahPaketAktif = $kurir->penugasan()
                    ->whereNull('tanggal_selesai')
                    ->whereHas('paket', function ($query) {
                        $query->where('status_paket', 'Dikirim');
                    })
                    ->count();

                if ($jumlahPaketAktif >= 20) {
                    throw ValidationException::withMessages([
                        'status_paket' => 'Kurir sudah menangani maksimal 20 paket Dikirim. Paket belum dapat dikirim.',
                    ]);
                }
            }

            $paketTerkunci->update([
                'status_paket' => $statusTujuan,
            ]);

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

    // Mencatat kegagalan pengiriman oleh Kurir.
    public function gagalKirim(
        Paket $paket,
        string $catatan,
        int $actorUserId
    ): void {
        DB::transaction(function () use (
            $paket,
            $catatan,
            $actorUserId
        ) {
            $paketTerkunci = Paket::whereKey($paket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($paketTerkunci->status_paket !== 'Dikirim') {
                throw ValidationException::withMessages([
                    'status_paket' => 'Gagal kirim hanya dapat dilaporkan untuk paket berstatus Dikirim.',
                ]);
            }

            if (trim($catatan) === '') {
                throw ValidationException::withMessages([
                    'catatan' => 'Alasan gagal kirim wajib diisi.',
                ]);
            }

            $penugasanAktif = $paketTerkunci->penugasan()
                ->whereNull('tanggal_selesai')
                ->first();

            if (!$penugasanAktif) {
                throw ValidationException::withMessages([
                    'status_paket' => 'Paket tidak memiliki penugasan kurir aktif.',
                ]);
            }

            $jumlahGagal = $paketTerkunci->jumlah_gagal + 1;

            $statusBaru = $jumlahGagal >= 2
                ? 'Retur'
                : 'Gagal Kirim';

            // Menyelesaikan penugasan kurir yang gagal mengirim.
            $penugasanAktif->update([
                'tanggal_selesai' => now(),
            ]);

            // Memperbarui jumlah kegagalan dan status paket.
            $paketTerkunci->update([
                'jumlah_gagal' => $jumlahGagal,
                'status_paket' => $statusBaru,
            ]);

            // Mencatat kegagalan ke riwayat status.
            RiwayatStatus::create([
                'paket_id' => $paketTerkunci->id,
                'actor_user_id' => $actorUserId,
                'status' => 'Gagal Kirim',
                'catatan' => trim($catatan),
                'created_at' => now(),
            ]);

            // Jika kegagalan kedua, catat status Retur juga.
            if ($statusBaru === 'Retur') {
                RiwayatStatus::create([
                    'paket_id' => $paketTerkunci->id,
                    'actor_user_id' => $actorUserId,
                    'status' => 'Retur',
                    'catatan' => 'Paket otomatis dikembalikan karena sudah mengalami dua kali gagal kirim.',
                    'created_at' => now(),
                ]);
            }
        });
    }
}
