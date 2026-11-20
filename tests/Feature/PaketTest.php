<?php

namespace Tests\Feature;

use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\RiwayatStatus;
use App\Models\Tarif;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PaketTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Pelanggan $pelanggan;
    protected Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Pengujian',
            'username' => 'admin_paket_test',
            'email' => 'admin_paket_test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'force_change_password' => false,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);

        $this->pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'PENGIRIM PENGUJIAN',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);

        $this->zona = Zona::create([
            'nama_zona' => 'Zona 1',
            'keterangan' => 'Zona pengujian',
        ]);

        Tarif::create([
            'zona_id' => $this->zona->id,
            'harga_per_kg' => 8000,
            'berlaku_mulai' => now()->toDateString(),
            'berlaku_sampai' => null,
            'created_by' => $this->admin->id,
        ]);
    }

    /**
     * Data input paket yang valid.
     */
    private function dataPaket(array $tambahan = []): array
    {
        return array_merge([
            'pelanggan_id' => $this->pelanggan->id,
            'nama_penerima' => 'PENERIMA PENGUJIAN',
            'no_telepon_penerima' => '081298765432',
            'kota_tujuan' => 'Bandung',
            'alamat_tujuan' => 'Jalan Pengujian Nomor 10',
            'zona_id' => $this->zona->id,
            'zona_manual' => '0',
            'berat_aktual' => '1.5',
            'jenis_layanan' => 'Reguler',
            'is_cod' => '0',
        ], $tambahan);
    }

    /**
     * Membuat paket untuk pengujian daftar pengiriman.
     */
    private function buatPaket(array $tambahan = []): Paket
    {
        return Paket::create(array_merge([
            'pelanggan_id' => $this->pelanggan->id,
            'nomor_resi' => 'TEST-RESI-' . uniqid(),
            'nama_penerima' => 'PENERIMA PENGUJIAN',
            'no_telepon_penerima' => '081298765432',
            'kota_tujuan' => 'Bandung',
            'alamat_tujuan' => 'Alamat Pengujian',
            'zona_id' => $this->zona->id,
            'zona_manual' => false,
            'berat_aktual' => 1.5,
            'berat_tagih' => 2,
            'jenis_layanan' => 'Reguler',
            'tarif_per_kg_snapshot' => 8000,
            'ongkir' => 16000,
            'is_cod' => false,
            'nilai_cod' => 0,
            'biaya_cod' => 0,
            'jumlah_gagal' => 0,
            'perlu_verifikasi' => false,
            'status_paket' => 'Diterima',
            'tanggal_masuk' => now()->toDateString(),
        ], $tambahan));
    }

    /*
    |--------------------------------------------------------------------------
    | PENGUJIAN DAFTAR PENGIRIMAN
    |--------------------------------------------------------------------------
    */

    public function test_admin_dapat_membuka_daftar_pengiriman(): void
    {
        $paket = $this->buatPaket();

        $response = $this->get(route('admin.paket.index'));

        $response->assertOk();
        $response->assertSee($paket->nomor_resi);
        $response->assertSee('PENERIMA PENGUJIAN');
    }

    public function test_admin_dapat_mencari_paket_berdasarkan_nomor_resi(): void
    {
        $paket = $this->buatPaket([
            'nomor_resi' => 'TEST-RESI-CARI-001',
        ]);

        $this->buatPaket([
            'nomor_resi' => 'TEST-RESI-LAIN-002',
        ]);

        $response = $this->get(
            route('admin.paket.index', [
                'search' => 'TEST-RESI-CARI-001',
            ])
        );

        $response->assertOk();
        $response->assertSee($paket->nomor_resi);
        $response->assertDontSee('TEST-RESI-LAIN-002');
    }

    public function test_admin_dapat_mencari_paket_berdasarkan_nama_penerima(): void
    {
        $this->buatPaket([
            'nama_penerima' => 'PENERIMA TARGET',
        ]);

        $this->buatPaket([
            'nomor_resi' => 'TEST-RESI-LAIN',
            'nama_penerima' => 'PENERIMA LAIN',
        ]);

        $response = $this->get(
            route('admin.paket.index', [
                'search' => 'PENERIMA TARGET',
            ])
        );

        $response->assertOk();
        $response->assertSee('PENERIMA TARGET');
        $response->assertDontSee('PENERIMA LAIN');
    }

    public function test_pagination_pengiriman_berfungsi(): void
    {
        foreach (range(1, 12) as $i) {
            $this->buatPaket([
                'nomor_resi' => 'TEST-PAGINATION-' . $i,
            ]);
        }

        $response = $this->get(route('admin.paket.index'));

        $response->assertOk();
        $response->assertSee('page=2', false);
    }

    public function test_admin_dapat_membuka_form_input_paket(): void
    {
        $response = $this->get(route('admin.paket.create'));

        $response->assertOk();
        $response->assertSee('Input Paket');
        $response->assertSee('PENGIRIM PENGUJIAN');
    }

    /*
    |--------------------------------------------------------------------------
    | PENGUJIAN VALIDASI INPUT PAKET
    |--------------------------------------------------------------------------
    */

    public function test_validasi_paket_menolak_data_kosong(): void
    {
        $response = $this->post(
            route('admin.paket.validasi'),
            [
                'aksi' => 'hitung',
            ]
        );

        $response->assertSessionHasErrors([
            'zona_id',
            'zona_manual',
            'pelanggan_id',
            'nama_penerima',
            'no_telepon_penerima',
            'kota_tujuan',
            'alamat_tujuan',
            'berat_aktual',
            'jenis_layanan',
            'is_cod',
        ]);

        $this->assertDatabaseCount('paket', 0);
    }

    public function test_validasi_paket_menolak_berat_nol(): void
    {
        $data = $this->dataPaket([
            'berat_aktual' => '0',
        ]);

        $response = $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'hitung'])
        );

        $response->assertSessionHasErrors('berat_aktual');

        $this->assertDatabaseCount('paket', 0);
    }

    public function test_validasi_paket_menolak_nomor_telepon_penerima_tidak_valid(): void
    {
        $data = $this->dataPaket([
            'no_telepon_penerima' => 'ABC123',
        ]);

        $response = $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'hitung'])
        );

        $response->assertSessionHasErrors('no_telepon_penerima');
    }

    public function test_validasi_paket_menolak_nilai_cod_kosong(): void
    {
        $data = $this->dataPaket([
            'is_cod' => '1',
            'nilai_cod' => '',
        ]);

        $response = $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'hitung'])
        );

        $response->assertSessionHasErrors('nilai_cod');
    }

    public function test_validasi_paket_menolak_nilai_cod_pada_non_cod(): void
    {
        $data = $this->dataPaket([
            'is_cod' => '0',
            'nilai_cod' => '100000',
        ]);

        $response = $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'hitung'])
        );

        $response->assertSessionHasErrors('nilai_cod');
    }

    /*
    |--------------------------------------------------------------------------
    | PENGUJIAN PERHITUNGAN PAKET
    |--------------------------------------------------------------------------
    */

    public function test_perhitungan_berat_tagih_dan_ongkir_reguler_benar(): void
    {
        $data = $this->dataPaket([
            'berat_aktual' => '1.5',
            'jenis_layanan' => 'Reguler',
        ]);

        $response = $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'hitung'])
        );

        $response->assertRedirect(
            route('admin.paket.create') . '#hasil-perhitungan'
        );

        $response->assertSessionHas('hasil_perhitungan', function ($hasil) {
            return $hasil['berat_tagih'] === 2
                && $hasil['tarif_per_kg'] === 8000
                && $hasil['ongkir'] === 16000
                && $hasil['biaya_cod'] === 0
                && $hasil['total_biaya'] === 16000;
        });

        $this->assertDatabaseCount('paket', 0);
    }

    public function test_perhitungan_layanan_express_benar(): void
    {
        $data = $this->dataPaket([
            'berat_aktual' => '2',
            'jenis_layanan' => 'Express',
        ]);

        $response = $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'hitung'])
        );

        $response->assertSessionHas('hasil_perhitungan', function ($hasil) {
            return $hasil['ongkir'] === 24000
                && $hasil['jenis_layanan'] === 'Express';
        });

        $this->assertDatabaseCount('paket', 0);
    }

    public function test_perhitungan_biaya_cod_menggunakan_minimum_dua_ribu(): void
    {
        $data = $this->dataPaket([
            'is_cod' => '1',
            'nilai_cod' => '10000',
        ]);

        $response = $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'hitung'])
        );

        $response->assertSessionHas('hasil_perhitungan', function ($hasil) {
            return $hasil['is_cod'] === true
                && $hasil['nilai_cod'] === 10000
                && $hasil['biaya_cod'] === 2000
                && $hasil['total_biaya'] === 18000;
        });

        $this->assertDatabaseCount('paket', 0);
    }

    public function test_perhitungan_biaya_cod_dua_persen_benar(): void
    {
        $data = $this->dataPaket([
            'is_cod' => '1',
            'nilai_cod' => '200000',
        ]);

        $response = $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'hitung'])
        );

        $response->assertSessionHas('hasil_perhitungan', function ($hasil) {
            return $hasil['biaya_cod'] === 4000
                && $hasil['total_biaya'] === 20000;
        });
    }

    public function test_perhitungan_menolak_zona_tanpa_tarif_aktif(): void
    {
        $zonaTanpaTarif = Zona::create([
            'nama_zona' => 'Zona Tanpa Tarif',
            'keterangan' => 'Zona untuk pengujian',
        ]);

        $data = $this->dataPaket([
            'zona_id' => $zonaTanpaTarif->id,
        ]);

        $response = $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'hitung'])
        );

        $response->assertSessionHasErrors('zona_id');

        $this->assertDatabaseCount('paket', 0);
    }

    /*
    |--------------------------------------------------------------------------
    | PENGUJIAN PENYIMPANAN PAKET
    |--------------------------------------------------------------------------
    */

    public function test_admin_dapat_menyimpan_paket_baru(): void
    {
        $data = $this->dataPaket();

        $response = $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'simpan'])
        );

        $response->assertRedirect(route('admin.paket.create'));

        $response->assertSessionHas('success');

        $paket = Paket::first();

        $this->assertNotNull($paket);

        $this->assertStringStartsWith(
            'PKE-' . now()->format('ymd') . '-',
            $paket->nomor_resi
        );

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'pelanggan_id' => $this->pelanggan->id,
            'nama_penerima' => 'PENERIMA PENGUJIAN',
            'berat_tagih' => 2,
            'tarif_per_kg_snapshot' => 8000,
            'ongkir' => 16000,
            'is_cod' => false,
            'biaya_cod' => 0,
            'status_paket' => 'Diterima',
        ]);

        $this->assertDatabaseHas('riwayat_status', [
            'paket_id' => $paket->id,
            'actor_user_id' => $this->admin->id,
            'status' => 'Diterima',
            'catatan' => 'Paket berhasil dibuat oleh Admin.',
        ]);
    }

    public function test_paket_cod_tersimpan_dengan_biaya_cod_yang_benar(): void
    {
        $data = $this->dataPaket([
            'is_cod' => '1',
            'nilai_cod' => '10000',
        ]);

        $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'simpan'])
        );

        $this->assertDatabaseHas('paket', [
            'pelanggan_id' => $this->pelanggan->id,
            'is_cod' => true,
            'nilai_cod' => 10000,
            'biaya_cod' => 2000,
            'status_paket' => 'Diterima',
        ]);
    }

    public function test_tombol_hitung_tidak_menyimpan_paket(): void
    {
        $data = $this->dataPaket();

        $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'hitung'])
        );

        $this->assertDatabaseCount('paket', 0);
        $this->assertDatabaseCount('riwayat_status', 0);
    }

    public function test_tombol_simpan_membuat_riwayat_status_awal(): void
    {
        $data = $this->dataPaket();

        $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'simpan'])
        );

        $paket = Paket::firstOrFail();

        $this->assertDatabaseHas('riwayat_status', [
            'paket_id' => $paket->id,
            'status' => 'Diterima',
        ]);

        $this->assertEquals(
            1,
            RiwayatStatus::where('paket_id', $paket->id)->count()
        );
    }
}