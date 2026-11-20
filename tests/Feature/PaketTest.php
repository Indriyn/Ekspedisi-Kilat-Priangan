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
use App\Models\Kurir;
use App\Models\Penugasan;
use App\Services\PaketStatusService;
use Illuminate\Validation\ValidationException;

class PaketTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Pelanggan $pelanggan;
    protected Zona $zona;
    private int $nomorKurirTest = 0;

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

    /**
     * Membuat akun dan profil kurir untuk pengujian.
     */
    private function buatKurir(bool $aktif = true): Kurir
    {
        $this->nomorKurirTest++;

        $nomor = str_pad(
            (string) $this->nomorKurirTest,
            3,
            '0',
            STR_PAD_LEFT
        );

        $user = User::create([
            'name' => 'Kurir Pengujian ' . $nomor,
            'username' => 'kurir_test_' . $nomor,
            'email' => 'kurir_test_' . $nomor . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'kurir',
            'force_change_password' => false,
            'is_active' => $aktif,
        ]);

        return Kurir::create([
            'user_id' => $user->id,
            'kode_kurir' => 'KUR-TEST-' . $nomor,
            'no_telepon' => '081234567' . $nomor,
            'alamat' => 'Alamat Kurir Pengujian',
        ]);
    }

    /**
     * Membuat penugasan kurir untuk paket pengujian.
     */
    private function buatPenugasan(
        Paket $paket,
        Kurir $kurir,
        ?string $tanggalSelesai = null
    ): Penugasan {
        return Penugasan::create([
            'paket_id' => $paket->id,
            'kurir_id' => $kurir->id,
            'admin_user_id' => $this->admin->id,
            'tanggal_penugasan' => now(),
            'tanggal_selesai' => $tanggalSelesai,
        ]);
    }

    /**
     * Membuat paket dengan status Dikirim dan penugasan aktif.
     */
    private function buatPaketDikirim(Kurir $kurir, array $tambahan = []): Paket
    {
        $paket = $this->buatPaket(array_merge([
            'status_paket' => 'Dikirim',
            'jumlah_gagal' => 0,
        ], $tambahan));

        $this->buatPenugasan($paket, $kurir);

        return $paket;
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

    /*
    |--------------------------------------------------------------------------
    | PENGUJIAN PENUGASAN KURIR
    |--------------------------------------------------------------------------
    */

    public function test_admin_dapat_menugaskan_paket_transit_kepada_kurir(): void
    {
        $kurir = $this->buatKurir();

        $paket = $this->buatPaket([
            'status_paket' => 'Transit',
        ]);

        $response = $this->post(
            route('admin.paket.assign-kurir', $paket->id),
            [
                'kurir_id' => $kurir->id,
            ]
        );

        $response->assertRedirect(
            route('admin.paket.show', $paket->id)
        );

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Dikirim',
        ]);

        $this->assertDatabaseHas('penugasan', [
            'paket_id' => $paket->id,
            'kurir_id' => $kurir->id,
            'admin_user_id' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('riwayat_status', [
            'paket_id' => $paket->id,
            'actor_user_id' => $this->admin->id,
            'status' => 'Dikirim',
        ]);
    }

    public function test_paket_yang_masih_memiliki_penugasan_aktif_tidak_dapat_ditugaskan_kembali(): void
    {
        $kurirPertama = $this->buatKurir();
        $kurirKedua = $this->buatKurir();

        $paket = $this->buatPaketDikirim($kurirPertama);

        $response = $this->post(
            route('admin.paket.assign-kurir', $paket->id),
            [
                'kurir_id' => $kurirKedua->id,
            ]
        );

        $response->assertSessionHasErrors('kurir_id');

        $this->assertDatabaseCount('penugasan', 1);

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Dikirim',
        ]);
    }

    public function test_admin_tidak_dapat_menugaskan_paket_kepada_kurir_nonaktif(): void
    {
        $kurir = $this->buatKurir(false);

        $paket = $this->buatPaket([
            'status_paket' => 'Transit',
        ]);

        $response = $this->post(
            route('admin.paket.assign-kurir', $paket->id),
            [
                'kurir_id' => $kurir->id,
            ]
        );

        $response->assertSessionHasErrors('kurir_id');

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Transit',
        ]);

        $this->assertDatabaseCount('penugasan', 0);
    }

    public function test_kurir_yang_sudah_menangani_dua_puluh_paket_tidak_dapat_menerima_penugasan_baru(): void
    {
        $kurir = $this->buatKurir();

        foreach (range(1, 20) as $i) {
            $this->buatPaketDikirim($kurir, [
                'nomor_resi' => 'TEST-KAPASITAS-' . $i,
            ]);
        }

        $paketBaru = $this->buatPaket([
            'status_paket' => 'Transit',
        ]);

        $response = $this->post(
            route('admin.paket.assign-kurir', $paketBaru->id),
            [
                'kurir_id' => $kurir->id,
            ]
        );

        $response->assertSessionHasErrors('kurir_id');

        $this->assertDatabaseHas('paket', [
            'id' => $paketBaru->id,
            'status_paket' => 'Transit',
        ]);

        $this->assertDatabaseCount('penugasan', 20);
    }

    /*
    |--------------------------------------------------------------------------
    | PENGUJIAN GAGAL KIRIM
    |--------------------------------------------------------------------------
    */

    public function test_kurir_dapat_melaporkan_gagal_kirim_pertama(): void
    {
        $kurir = $this->buatKurir();

        $paket = $this->buatPaketDikirim($kurir);

        $service = app(PaketStatusService::class);

        $service->gagalKirim(
            $paket,
            'Penerima tidak berada di alamat.',
            $kurir->user_id
        );

        $paket->refresh();

        $this->assertSame('Gagal Kirim', $paket->status_paket);
        $this->assertSame(1, (int) $paket->jumlah_gagal);

        $penugasan = Penugasan::where('paket_id', $paket->id)
            ->firstOrFail();

        $this->assertNotNull($penugasan->tanggal_selesai);

        $this->assertDatabaseHas('riwayat_status', [
            'paket_id' => $paket->id,
            'actor_user_id' => $kurir->user_id,
            'status' => 'Gagal Kirim',
            'catatan' => 'Penerima tidak berada di alamat.',
        ]);
    }

    public function test_kurir_yang_bukan_petugas_paket_tidak_dapat_melaporkan_gagal_kirim(): void
    {
        $kurirDitugaskan = $this->buatKurir();
        $kurirLain = $this->buatKurir();

        $paket = $this->buatPaketDikirim($kurirDitugaskan);

        $service = app(PaketStatusService::class);

        try {
            $service->gagalKirim(
                $paket,
                'Percobaan gagal oleh kurir lain.',
                $kurirLain->user_id
            );

            $this->fail('Kurir yang tidak ditugaskan seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'status_paket',
                $exception->errors()
            );
        }

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Dikirim',
            'jumlah_gagal' => 0,
        ]);
    }

    public function test_gagal_kirim_wajib_memiliki_catatan(): void
    {
        $kurir = $this->buatKurir();

        $paket = $this->buatPaketDikirim($kurir);

        $service = app(PaketStatusService::class);

        try {
            $service->gagalKirim(
                $paket,
                '   ',
                $kurir->user_id
            );

            $this->fail('Catatan gagal kirim seharusnya wajib diisi.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'catatan',
                $exception->errors()
            );
        }

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Dikirim',
            'jumlah_gagal' => 0,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PENGUJIAN PENUGASAN ULANG
    |--------------------------------------------------------------------------
    */

    public function test_paket_gagal_kirim_pertama_dapat_ditugaskan_ulang(): void
    {
        $kurirPertama = $this->buatKurir();
        $kurirKedua = $this->buatKurir();

        $paket = $this->buatPaketDikirim($kurirPertama);

        // Kurir pertama melaporkan gagal kirim.
        app(PaketStatusService::class)->gagalKirim(
            $paket,
            'Penerima tidak berada di tempat.',
            $kurirPertama->user_id
        );

        $paket->refresh();

        $this->assertSame('Gagal Kirim', $paket->status_paket);
        $this->assertSame(1, (int) $paket->jumlah_gagal);

        // Admin menugaskan ulang kepada kurir kedua.
        $response = $this->post(
            route('admin.paket.assign-kurir', $paket->id),
            [
                'kurir_id' => $kurirKedua->id,
            ]
        );

        $response->assertRedirect(
            route('admin.paket.show', $paket->id)
        );

        $paket->refresh();

        $this->assertSame('Dikirim', $paket->status_paket);

        $this->assertDatabaseCount('penugasan', 2);

        $this->assertDatabaseHas('penugasan', [
            'paket_id' => $paket->id,
            'kurir_id' => $kurirPertama->id,
        ]);

        $this->assertDatabaseHas('penugasan', [
            'paket_id' => $paket->id,
            'kurir_id' => $kurirKedua->id,
            'tanggal_selesai' => null,
        ]);
    }

    public function test_gagal_kirim_kedua_tetap_berstatus_gagal_kirim(): void
    {
        $kurirPertama = $this->buatKurir();
        $kurirKedua = $this->buatKurir();

        $paket = $this->buatPaketDikirim($kurirPertama);

        $service = app(PaketStatusService::class);

        // Kegagalan pertama.
        $service->gagalKirim(
            $paket,
            'Penerima tidak ada.',
            $kurirPertama->user_id
        );

        // Admin menugaskan ulang.
        $response = $this->post(
            route('admin.paket.assign-kurir', $paket->id),
            [
                'kurir_id' => $kurirKedua->id,
            ]
        );

        $response->assertRedirect(
            route('admin.paket.show', $paket->id)
        );

        // Kegagalan kedua oleh kurir kedua.
        $service->gagalKirim(
            $paket,
            'Pengiriman kedua tetap gagal.',
            $kurirKedua->user_id
        );

        $paket->refresh();

        $this->assertSame('Gagal Kirim', $paket->status_paket);
        $this->assertSame(2, (int) $paket->jumlah_gagal);

        $this->assertDatabaseCount('riwayat_status', 3);

        $this->assertDatabaseHas('riwayat_status', [
            'paket_id' => $paket->id,
            'status' => 'Gagal Kirim',
            'catatan' => 'Pengiriman kedua tetap gagal.',
        ]);
    }

    public function test_paket_yang_gagal_kirim_dua_kali_tidak_dapat_ditugaskan_ulang(): void
    {
        $kurirPertama = $this->buatKurir();
        $kurirKedua = $this->buatKurir();
        $kurirKetiga = $this->buatKurir();

        $paket = $this->buatPaketDikirim($kurirPertama);

        $service = app(PaketStatusService::class);

        // Gagal kirim pertama.
        $service->gagalKirim(
            $paket,
            'Percobaan pertama gagal.',
            $kurirPertama->user_id
        );

        // Penugasan ulang.
        $this->post(
            route('admin.paket.assign-kurir', $paket->id),
            [
                'kurir_id' => $kurirKedua->id,
            ]
        );

        // Gagal kirim kedua.
        $service->gagalKirim(
            $paket,
            'Percobaan kedua gagal.',
            $kurirKedua->user_id
        );

        // Admin mencoba menugaskan ulang untuk ketiga kalinya.
        $response = $this->post(
            route('admin.paket.assign-kurir', $paket->id),
            [
                'kurir_id' => $kurirKetiga->id,
            ]
        );

        $response->assertSessionHasErrors('kurir_id');

        $paket->refresh();

        $this->assertSame('Gagal Kirim', $paket->status_paket);
        $this->assertSame(2, (int) $paket->jumlah_gagal);

        $this->assertDatabaseCount('penugasan', 2);
    }

    /*
    |--------------------------------------------------------------------------
    | PENGUJIAN STATUS RETUR
    |--------------------------------------------------------------------------
    */

    public function test_admin_dapat_mengubah_gagal_kirim_kedua_menjadi_retur(): void
    {
        $kurirPertama = $this->buatKurir();
        $kurirKedua = $this->buatKurir();

        $paket = $this->buatPaketDikirim($kurirPertama);

        $service = app(PaketStatusService::class);

        // Gagal kirim pertama.
        $service->gagalKirim(
            $paket,
            'Penerima tidak ada.',
            $kurirPertama->user_id
        );

        // Penugasan ulang.
        $this->post(
            route('admin.paket.assign-kurir', $paket->id),
            [
                'kurir_id' => $kurirKedua->id,
            ]
        );

        // Gagal kirim kedua.
        $service->gagalKirim(
            $paket,
            'Penerima tetap tidak dapat ditemui.',
            $kurirKedua->user_id
        );

        // Admin menetapkan Retur.
        $response = $this->patch(
            route('admin.paket.update-status', $paket->id),
            [
                'status_paket' => 'Retur',
                'catatan' => 'Paket dikembalikan kepada pengirim.',
            ]
        );

        $response->assertRedirect(
            route('admin.paket.show', $paket->id)
        );

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Retur',
            'jumlah_gagal' => 2,
        ]);

        $this->assertDatabaseHas('riwayat_status', [
            'paket_id' => $paket->id,
            'actor_user_id' => $this->admin->id,
            'status' => 'Retur',
            'catatan' => 'Paket dikembalikan kepada pengirim.',
        ]);
    }

    public function test_admin_tidak_dapat_mengubah_gagal_kirim_pertama_menjadi_retur(): void
    {
        $kurir = $this->buatKurir();

        $paket = $this->buatPaketDikirim($kurir);

        app(PaketStatusService::class)->gagalKirim(
            $paket,
            'Penerima tidak ada.',
            $kurir->user_id
        );

        $response = $this->patch(
            route('admin.paket.update-status', $paket->id),
            [
                'status_paket' => 'Retur',
                'catatan' => 'Paket dikembalikan.',
            ]
        );

        $response->assertSessionHasErrors('status_paket');

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Gagal Kirim',
            'jumlah_gagal' => 1,
        ]);
    }

    public function test_admin_wajib_mengisi_catatan_saat_menetapkan_retur(): void
    {
        $kurirPertama = $this->buatKurir();
        $kurirKedua = $this->buatKurir();

        $paket = $this->buatPaketDikirim($kurirPertama);

        $service = app(PaketStatusService::class);

        $service->gagalKirim(
            $paket,
            'Gagal pertama.',
            $kurirPertama->user_id
        );

        $this->post(
            route('admin.paket.assign-kurir', $paket->id),
            [
                'kurir_id' => $kurirKedua->id,
            ]
        );

        $service->gagalKirim(
            $paket,
            'Gagal kedua.',
            $kurirKedua->user_id
        );

        $response = $this->patch(
            route('admin.paket.update-status', $paket->id),
            [
                'status_paket' => 'Retur',
                'catatan' => '   ',
            ]
        );

        $response->assertSessionHasErrors('catatan');

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Gagal Kirim',
            'jumlah_gagal' => 2,
        ]);
    }


    public function test_ongkir_paket_lama_tidak_berubah_setelah_tarif_diperbarui(): void
    {
        $data = $this->dataPaket([
            'berat_aktual' => '1',
            'jenis_layanan' => 'Reguler',
        ]);

        $this->post(
            route('admin.paket.validasi'),
            array_merge($data, ['aksi' => 'simpan'])
        );

        $paket = Paket::firstOrFail();

        $this->assertSame(8000, $paket->tarif_per_kg_snapshot);
        $this->assertSame(8000, $paket->ongkir);

        // Tarif baru berlaku mulai besok.
        Tarif::create([
            'zona_id' => $this->zona->id,
            'harga_per_kg' => 12000,
            'berlaku_mulai' => now()->addDay()->toDateString(),
            'berlaku_sampai' => null,
            'created_by' => $this->admin->id,
        ]);

        // Nilai paket lama harus tetap sama.
        $paket->refresh();

        $this->assertSame(8000, $paket->tarif_per_kg_snapshot);
        $this->assertSame(8000, $paket->ongkir);
    }

}