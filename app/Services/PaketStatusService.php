<?php

namespace App\Services;

use App\Models\Paket;
use App\Models\Kurir;
use App\Models\RiwayatStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaketStatusService
{
    /**
     * Perubahan status yang boleh dilakukan melalui fitur
     * perubahan status Admin, bukan melalui penugasan kurir.
     */
    public function validasiTransisi(
        string $statusSekarang,
        string $statusTujuan,
        int $jumlahGagal = 0
    ): void {
        if (in_array($statusSekarang, ['Terkirim', 'Retur'], true)) {
            throw ValidationException::withMessages([
                'status_paket' => 'Paket sudah berstatus final dan tidak dapat diubah kembali.',
            ]);
        }

        $boleh = false;

        if (
            $statusSekarang === 'Diterima' &&
            $statusTujuan === 'Transit'
        ) {
            $boleh = true;
        }

        if (
            $statusSekarang === 'Gagal Kirim' &&
            $statusTujuan === 'Retur' &&
            $jumlahGagal >= 2
        ) {
            $boleh = true;
        }

        if (!$boleh) {
            throw ValidationException::withMessages([
                'status_paket' => 'Perubahan status tidak sesuai dengan alur pengiriman.',
            ]);
        }
    }

    /**
     * Perubahan status yang dilakukan Admin.
     */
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

            $aktor = User::findOrFail($actorUserId);

            if ($aktor->role !== 'admin' || !$aktor->is_active) {
                throw ValidationException::withMessages([
                    'status_paket' => 'Hanya Admin aktif yang dapat mengubah status paket.',
                ]);
            }

            $this->validasiTransisi(
                $paketTerkunci->status_paket,
                $statusTujuan,
                (int) $paketTerkunci->jumlah_gagal
            );

            if ($statusTujuan === 'Retur' && trim($catatan ?? '') === '') {
                throw ValidationException::withMessages([
                    'catatan' => 'Catatan Retur wajib diisi.',
                ]);
            }

            $paketTerkunci->update([
                'status_paket' => $statusTujuan,
            ]);

            RiwayatStatus::create([
                'paket_id' => $paketTerkunci->id,
                'actor_user_id' => $actorUserId,
                'status' => $statusTujuan,
                'catatan' => trim($catatan ?? '') !== ''
                    ? trim($catatan)
                    : 'Status paket diubah menjadi Transit oleh Admin.',
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Mencatat kegagalan pengiriman oleh Kurir yang ditugaskan.
     */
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

            $aktor = User::findOrFail($actorUserId);

            if (
                $aktor->role !== 'kurir' ||
                !$aktor->is_active ||
                $aktor->force_change_password
            ) {
                throw ValidationException::withMessages([
                    'status_paket' => 'Akun Kurir tidak memiliki izin melaporkan pengiriman.',
                ]);
            }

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

            if ((int) $paketTerkunci->jumlah_gagal >= 2) {
                throw ValidationException::withMessages([
                    'status_paket' => 'Paket sudah mengalami dua kali gagal kirim.',
                ]);
            }

            $kurir = Kurir::where('user_id', $actorUserId)
                ->first();

            if (!$kurir) {
                throw ValidationException::withMessages([
                    'status_paket' => 'Profil Kurir tidak ditemukan.',
                ]);
            }

            $penugasanAktif = $paketTerkunci->penugasan()
                ->where('kurir_id', $kurir->id)
                ->whereNull('tanggal_selesai')
                ->lockForUpdate()
                ->first();

            if (!$penugasanAktif) {
                throw ValidationException::withMessages([
                    'status_paket' => 'Paket ini tidak ditugaskan kepada akun Kurir yang sedang login.',
                ]);
            }

            $jumlahGagal = (int) $paketTerkunci->jumlah_gagal + 1;

            $penugasanAktif->update([
                'tanggal_selesai' => now(),
            ]);

            // Kegagalan kedua tetap berstatus Gagal Kirim.
            // Retur harus ditetapkan secara terpisah oleh Admin.
            $paketTerkunci->update([
                'jumlah_gagal' => $jumlahGagal,
                'status_paket' => 'Gagal Kirim',
            ]);

            RiwayatStatus::create([
                'paket_id' => $paketTerkunci->id,
                'actor_user_id' => $actorUserId,
                'status' => 'Gagal Kirim',
                'catatan' => trim($catatan),
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Mencatat keberhasilan pengiriman oleh Kurir yang ditugaskan.
     */
    public function terkirim(
        Paket $paket,
        int $actorUserId,
        ?string $catatan = null
    ): void {
        DB::transaction(function () use (
            $paket,
            $actorUserId,
            $catatan
        ) {
            $paketTerkunci = Paket::whereKey($paket->id)
                ->lockForUpdate()
                ->firstOrFail();

            $aktor = User::findOrFail($actorUserId);

            if (
                $aktor->role !== 'kurir' ||
                !$aktor->is_active ||
                $aktor->force_change_password
            ) {
                throw ValidationException::withMessages([
                    'status_paket' => 'Akun Kurir tidak memiliki izin menyelesaikan pengiriman.',
                ]);
            }

            if ($paketTerkunci->status_paket !== 'Dikirim') {
                throw ValidationException::withMessages([
                    'status_paket' => 'Paket hanya dapat ditandai Terkirim jika berstatus Dikirim.',
                ]);
            }

            $kurir = Kurir::where('user_id', $actorUserId)
                ->first();

            if (!$kurir) {
                throw ValidationException::withMessages([
                    'status_paket' => 'Profil Kurir tidak ditemukan.',
                ]);
            }

            $penugasanAktif = $paketTerkunci->penugasan()
                ->where('kurir_id', $kurir->id)
                ->whereNull('tanggal_selesai')
                ->lockForUpdate()
                ->first();

            if (!$penugasanAktif) {
                throw ValidationException::withMessages([
                    'status_paket' => 'Paket ini tidak ditugaskan kepada akun Kurir yang sedang login.',
                ]);
            }

            $penugasanAktif->update([
                'tanggal_selesai' => now(),
            ]);

            $paketTerkunci->update([
                'status_paket' => 'Terkirim',
            ]);

            RiwayatStatus::create([
                'paket_id' => $paketTerkunci->id,
                'actor_user_id' => $actorUserId,
                'status' => 'Terkirim',
                'catatan' => trim($catatan ?? '') !== ''
                    ? trim($catatan)
                    : 'Paket berhasil diterima oleh penerima.',
                'created_at' => now(),
            ]);
        });
    }

}
