<?php

namespace Database\Seeders;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\Penugasan;
use App\Models\RiwayatStatus;
use App\Models\Tarif;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $admin = User::where('role', 'admin')->first();
            $zona = Zona::where('nama_zona', 'Zona 1')->first();

            if (!$admin || !$zona) {
                throw new RuntimeException(
                    'Jalankan seeder akun staf dan zona terlebih dahulu.'
                );
            }

            $tarif = Tarif::where('zona_id', $zona->id)
                ->whereDate('berlaku_mulai', '<=', now()->toDateString())
                ->where(function ($query): void {
                    $query->whereNull('berlaku_sampai')
                        ->orWhereDate('berlaku_sampai', '>=', now()->toDateString());
                })
                ->orderByDesc('berlaku_mulai')
                ->first();

            if (!$tarif) {
                throw new RuntimeException(
                    'Tarif aktif untuk Zona 1 tidak ditemukan. Jalankan TarifSeeder terlebih dahulu.'
                );
            }

            // Akun khusus demo; tidak mengubah akun kurir hasil impor CSV.
            $userKurir = User::where('username', 'KUR-DEMO')->first();

            if ($userKurir && $userKurir->role !== 'kurir') {
                throw new RuntimeException(
                    'Username KUR-DEMO sudah digunakan oleh akun selain kurir.'
                );
            }

            $userKurir = User::updateOrCreate(
                ['username' => 'KUR-DEMO'],
                [
                    'name' => 'Kurir Demo UKK',
                    'email' => 'kurir-demo@example.test',
                    'password' => 'KurirDemo123',
                    'role' => 'kurir',
                    'force_change_password' => true,
                    'is_active' => true,
                ]
            );

            $kodeKurirDemo = Kurir::where('kode_kurir', 'DEMO-UKK')->first();

            if ($kodeKurirDemo && $kodeKurirDemo->user_id !== $userKurir->id) {
                throw new RuntimeException(
                    'Kode kurir DEMO-UKK sudah digunakan oleh data kurir lain.'
                );
            }

            $kurir = Kurir::updateOrCreate(
                ['user_id' => $userKurir->id],
                [
                    'kode_kurir' => 'DEMO-UKK',
                    'no_telepon' => '081234567890',
                    'alamat' => 'Alamat khusus data demo UKK',
                ]
            );

            // Pengirim khusus demo agar data pelanggan perusahaan tetap utuh.
            $pelanggan = Pelanggan::firstOrCreate(
                [
                    'nama_pelanggan' => 'Pelanggan Demo UKK',
                    'no_telepon' => '081234567891',
                ],
                [
                    'alamat' => 'Alamat khusus data demo UKK',
                    'kota' => 'Bandung',
                ]
            );

            for ($nomor = 1; $nomor <= 20; $nomor++) {
                $resi = sprintf('UKK-DEMO-2026-%03d', $nomor);
                $paketLama = Paket::where('nomor_resi', $resi)->first();

                if ($paketLama && $paketLama->pelanggan_id !== $pelanggan->id) {
                    throw new RuntimeException(
                        "Nomor resi {$resi} sudah digunakan oleh data selain demo. Seeder dihentikan agar data impor tidak berubah."
                    );
                }

                $paket = Paket::updateOrCreate(
                    ['nomor_resi' => $resi],
                    [
                        'pelanggan_id' => $pelanggan->id,
                        'nama_penerima' => sprintf('Penerima Demo %02d', $nomor),
                        'no_telepon_penerima' => '081234567892',
                        'kota_tujuan' => 'Bandung',
                        'alamat_tujuan' => sprintf('Alamat tujuan demo nomor %02d', $nomor),
                        'zona_id' => $zona->id,
                        'zona_manual' => false,
                        'berat_aktual' => 1.00,
                        'berat_tagih' => 1,
                        'jenis_layanan' => 'Reguler',
                        'tarif_per_kg_snapshot' => $tarif->harga_per_kg,
                        'ongkir' => $tarif->harga_per_kg,
                        'is_cod' => false,
                        'nilai_cod' => null,
                        'biaya_cod' => 0,
                        'jumlah_gagal' => 0,
                        'perlu_verifikasi' => false,
                        'status_paket' => 'Dikirim',
                        'tanggal_masuk' => now()->toDateString(),
                    ]
                );

                // Hanya merapikan penugasan milik resi demo ini saat seeder diulang.
                Penugasan::where('paket_id', $paket->id)
                    ->whereNull('tanggal_selesai')
                    ->delete();

                Penugasan::create([
                    'paket_id' => $paket->id,
                    'kurir_id' => $kurir->id,
                    'admin_user_id' => $admin->id,
                    'tanggal_penugasan' => now(),
                    'tanggal_selesai' => null,
                ]);

                $riwayatSudahAda = RiwayatStatus::where('paket_id', $paket->id)
                    ->where('status', 'Dikirim')
                    ->exists();

                if (!$riwayatSudahAda) {
                    RiwayatStatus::create([
                        'paket_id' => $paket->id,
                        'actor_user_id' => $admin->id,
                        'status' => 'Dikirim',
                        'catatan' => 'Paket demo disiapkan untuk pengujian UKK.',
                        'created_at' => now(),
                    ]);
                }
            }
        });
    }
}
