<?php

namespace Tests\Feature;

use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\RiwayatStatus;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Pelanggan $pelanggan;
    private Zona $zona;
    private Paket $paket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Petugas Internal Rahasia',
            'username' => 'admin_tracking_test',
            'email' => 'admin_tracking_test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'force_change_password' => false,
            'is_active' => true,
        ]);

        $this->pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'Nama Pengirim Rahasia',
            'no_telepon' => '081234567890',
            'alamat' => 'Alamat Pengirim Rahasia',
        ]);

        $this->zona = Zona::create([
            'nama_zona' => 'Zona 1',
            'keterangan' => 'Bandung Raya',
        ]);

        $this->paket = Paket::create([
            'pelanggan_id' => $this->pelanggan->id,
            'nomor_resi' => 'PKE-261120-0001',
            'nama_penerima' => 'PENERIMA PENGUJIAN',
            'no_telepon_penerima' => '081298765432',
            'kota_tujuan' => 'Bandung',
            'alamat_tujuan' => 'Alamat Tujuan Rahasia Nomor 99',
            'zona_id' => $this->zona->id,
            'zona_manual' => false,
            'berat_aktual' => 1,
            'berat_tagih' => 1,
            'jenis_layanan' => 'Reguler',
            'tarif_per_kg_snapshot' => 8000,
            'ongkir' => 8000,
            'is_cod' => true,
            'nilai_cod' => 987654321,
            'biaya_cod' => 19753087,
            'jumlah_gagal' => 0,
            'perlu_verifikasi' => false,
            'status_paket' => 'Transit',
            'tanggal_masuk' => now()->toDateString(),
        ]);

        RiwayatStatus::create([
            'paket_id' => $this->paket->id,
            'actor_user_id' => $this->admin->id,
            'status' => 'Diterima',
            'catatan' => 'Paket diterima di kantor.',
            'created_at' => now()->subHours(3),
        ]);

        RiwayatStatus::create([
            'paket_id' => $this->paket->id,
            'actor_user_id' => $this->admin->id,
            'status' => 'Transit',
            'catatan' => 'Paket sedang dalam perjalanan menuju kota tujuan.',
            'created_at' => now(),
        ]);
    }

    public function test_pelanggan_dapat_mencari_resi_tanpa_login(): void
    {
        $response = $this->get(route('tracking.index', [
            'resi' => $this->paket->nomor_resi,
        ]));

        $response->assertOk();
        $response->assertSee($this->paket->nomor_resi);
        $response->assertSee('PENERIMA PENGUJIAN');
        $response->assertSee('Bandung');
        $response->assertSee('Transit');
    }

    public function test_nomor_resi_tidak_ditemukan_menampilkan_pesan(): void
    {
        $response = $this->get(route('tracking.index', [
            'resi' => 'PKE-999999-9999',
        ]));

        $response->assertOk();
        $response->assertSee('Nomor Resi Tidak Ditemukan');
    }

    public function test_nomor_telepon_penerima_disamarkan(): void
    {
        $response = $this->get(route('tracking.index', [
            'resi' => $this->paket->nomor_resi,
        ]));

        $response->assertOk();

        $response->assertDontSee('081298765432');

        // Tujuh digit awal dipertahankan, sisanya disamarkan.
        $response->assertSee('0812987*****');
    }

    public function test_data_pribadi_dan_informasi_internal_tidak_ditampilkan(): void
    {
        $response = $this->get(route('tracking.index', [
            'resi' => $this->paket->nomor_resi,
        ]));

        $response->assertOk();

        $response->assertDontSee('Alamat Tujuan Rahasia Nomor 99');
        $response->assertDontSee('Alamat Pengirim Rahasia');
        $response->assertDontSee('Nama Pengirim Rahasia');
        $response->assertDontSee('Petugas Internal Rahasia');
        $response->assertDontSee('987654321');
        $response->assertDontSee('19753087');
    }

    public function test_riwayat_tracking_menampilkan_status_waktu_dan_catatan(): void
    {
        $response = $this->get(route('tracking.index', [
            'resi' => $this->paket->nomor_resi,
        ]));

        $response->assertOk();
        $response->assertSee('Riwayat Perjalanan Paket');
        $response->assertSee('Diterima');
        $response->assertSee('Transit');
        $response->assertSee('Paket diterima di kantor.');
        $response->assertSee(
            'Paket sedang dalam perjalanan menuju kota tujuan.'
        );
    }
}
