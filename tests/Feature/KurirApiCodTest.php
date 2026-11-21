<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\Penugasan;
use App\Models\SetoranCod;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class KurirApiCodTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Pelanggan $pelanggan;
    private Zona $zona;

    private function buatKurir(
        bool $aktif = true,
        bool $wajibGantiPassword = false
    ): Kurir {
        $kode = 'KUR-' . strtoupper(substr(uniqid(), -8));

        $user = User::create([
            'name' => 'Kurir Pengujian',
            'username' => $kode,
            'email' => strtolower($kode) . '@kurir.test',
            'password' => Hash::make('password123'),
            'role' => 'kurir',
            'force_change_password' => $wajibGantiPassword,
            'is_active' => $aktif,
        ]);

        return Kurir::create([
            'user_id' => $user->id,
            'kode_kurir' => $kode,
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);
    }

    private function buatPaket(array $tambahan = []): Paket
    {
        return Paket::create(array_merge([
            'pelanggan_id' => $this->pelanggan->id,
            'nomor_resi' => 'TEST-COD-' . strtoupper(uniqid()),
            'nama_penerima' => 'PENERIMA COD',
            'no_telepon_penerima' => '081298765432',
            'kota_tujuan' => 'Bandung',
            'alamat_tujuan' => 'Jalan Pengujian Nomor 10',
            'zona_id' => $this->zona->id,
            'zona_manual' => false,
            'berat_aktual' => 1.5,
            'berat_tagih' => 2,
            'jenis_layanan' => 'Reguler',
            'tarif_per_kg_snapshot' => 8000,
            'ongkir' => 16000,
            'is_cod' => true,
            'nilai_cod' => 100000,
            'biaya_cod' => 2000,
            'jumlah_gagal' => 0,
            'perlu_verifikasi' => false,
            'status_paket' => 'Terkirim',
            'tanggal_masuk' => now()->toDateString(),
        ], $tambahan));
    }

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

    private function buatSetoran(Paket $paket, int $jumlah): SetoranCod
    {
        return SetoranCod::create([
            'paket_id' => $paket->id,
            'admin_user_id' => $this->admin->id,
            'jumlah_setoran' => $jumlah,
            'tanggal_setoran' => now(),
        ]);
    }

    private function tokenKurir(Kurir $kurir): string
    {
        return $kurir->user
            ->createToken('kurir-app')
            ->plainTextToken;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Pengujian',
            'username' => 'admin_api_cod',
            'email' => 'admin_api_cod@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'force_change_password' => false,
            'is_active' => true,
        ]);

        $this->pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'PENGIRIM COD',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);

        $this->zona = Zona::create([
            'nama_zona' => 'Zona 1',
            'keterangan' => 'Zona pengujian COD',
        ]);
    }

    public function test_kurir_dapat_melihat_rekap_cod_miliknya(): void
    {
        $kurir = $this->buatKurir();

        $paket = $this->buatPaket([
            'nilai_cod' => 150000,
        ]);

        $this->buatPenugasan($paket, $kurir);

        $this->withToken($this->tokenKurir($kurir))
            ->getJson('/api/kurir/cod')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.kurir.kode_kurir', $kurir->kode_kurir)
            ->assertJsonPath('data.ringkasan.jumlah_paket', 1)
            ->assertJsonPath('data.ringkasan.total_cod', 150000)
            ->assertJsonPath('data.ringkasan.total_disetor', 0)
            ->assertJsonPath('data.ringkasan.total_belum_disetor', 150000)
            ->assertJsonPath('data.daftar_paket.0.status_setoran', 'Belum Disetor');
    }

    public function test_paket_cod_milik_kurir_lain_tidak_ikut_dihitung(): void
    {
        $kurirSaya = $this->buatKurir();
        $kurirLain = $this->buatKurir();

        $paketSaya = $this->buatPaket([
            'nilai_cod' => 100000,
        ]);
        $this->buatPenugasan($paketSaya, $kurirSaya);

        $paketLain = $this->buatPaket([
            'nilai_cod' => 200000,
        ]);
        $this->buatPenugasan($paketLain, $kurirLain);

        $this->withToken($this->tokenKurir($kurirSaya))
            ->getJson('/api/kurir/cod')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.jumlah_paket', 1)
            ->assertJsonPath('data.ringkasan.total_cod', 100000)
            ->assertJsonMissing([
                'nomor_resi' => $paketLain->nomor_resi,
            ]);
    }

    public function test_paket_non_cod_tidak_ikut_dihitung(): void
    {
        $kurir = $this->buatKurir();

        $paketCod = $this->buatPaket([
            'nilai_cod' => 100000,
        ]);
        $this->buatPenugasan($paketCod, $kurir);

        $paketNonCod = $this->buatPaket([
            'is_cod' => false,
            'nilai_cod' => 0,
            'biaya_cod' => 0,
        ]);
        $this->buatPenugasan($paketNonCod, $kurir);

        $this->withToken($this->tokenKurir($kurir))
            ->getJson('/api/kurir/cod')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.jumlah_paket', 1)
            ->assertJsonPath('data.ringkasan.total_cod', 100000)
            ->assertJsonMissing([
                'nomor_resi' => $paketNonCod->nomor_resi,
            ]);
    }

    public function test_paket_yang_belum_terkirim_tidak_ikut_dihitung(): void
    {
        $kurir = $this->buatKurir();

        $paketTerkirim = $this->buatPaket();
        $this->buatPenugasan($paketTerkirim, $kurir);

        $paketDikirim = $this->buatPaket([
            'status_paket' => 'Dikirim',
        ]);
        $this->buatPenugasan($paketDikirim, $kurir);

        $this->withToken($this->tokenKurir($kurir))
            ->getJson('/api/kurir/cod')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.jumlah_paket', 1)
            ->assertJsonMissing([
                'nomor_resi' => $paketDikirim->nomor_resi,
            ]);
    }

    public function test_total_cod_disetor_dan_belum_disetor_dihitung_dengan_benar(): void
    {
        $kurir = $this->buatKurir();

        $paketDisetor = $this->buatPaket([
            'nilai_cod' => 100000,
        ]);
        $this->buatPenugasan($paketDisetor, $kurir);
        $this->buatSetoran($paketDisetor, 100000);

        $paketBelumDisetor = $this->buatPaket([
            'nilai_cod' => 150000,
        ]);
        $this->buatPenugasan($paketBelumDisetor, $kurir);

        $this->withToken($this->tokenKurir($kurir))
            ->getJson('/api/kurir/cod')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.jumlah_paket', 2)
            ->assertJsonPath('data.ringkasan.total_cod', 250000)
            ->assertJsonPath('data.ringkasan.total_disetor', 100000)
            ->assertJsonPath('data.ringkasan.total_belum_disetor', 150000);
    }

    public function test_rekap_menggunakan_kurir_dengan_penugasan_terakhir(): void
    {
        $kurirLama = $this->buatKurir();
        $kurirBaru = $this->buatKurir();

        $paket = $this->buatPaket([
            'nilai_cod' => 175000,
        ]);

        $this->buatPenugasan(
            $paket,
            $kurirLama,
            now()->toDateTimeString()
        );

        $this->buatPenugasan($paket, $kurirBaru);

        $this->withToken($this->tokenKurir($kurirBaru))
            ->getJson('/api/kurir/cod')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.jumlah_paket', 1)
            ->assertJsonPath('data.ringkasan.total_cod', 175000);

            // Kurir baru harus mendapatkan paket.
        $this->withToken($this->tokenKurir($kurirBaru))
            ->getJson('/api/kurir/cod')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.jumlah_paket', 1)
            ->assertJsonPath('data.ringkasan.total_cod', 175000);

        // Reset guard agar autentikasi request berikutnya dimulai ulang.
        Auth::forgetGuards();

        // Kurir lama tidak boleh mendapatkan paket.
        $this->withToken($this->tokenKurir($kurirLama))
            ->getJson('/api/kurir/cod')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.jumlah_paket', 0)
            ->assertJsonPath('data.ringkasan.total_cod', 0);

        $this->withToken($this->tokenKurir($kurirLama))
            ->getJson('/api/kurir/cod')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.jumlah_paket', 0)
            ->assertJsonPath('data.ringkasan.total_cod', 0);
    }

    public function test_kurir_wajib_mengganti_password_pertama_sebelum_melihat_rekap_cod(): void
    {
        $kurir = $this->buatKurir(
            aktif: true,
            wajibGantiPassword: true
        );

        $this->withToken($this->tokenKurir($kurir))
            ->getJson('/api/kurir/cod')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_rekap_cod_tidak_dapat_diakses_tanpa_token(): void
    {
        $this->getJson('/api/kurir/cod')
            ->assertUnauthorized();
    }

    public function test_kurir_tanpa_data_profil_tidak_dapat_melihat_rekap_cod(): void
    {
        $user = User::create([
            'name' => 'Kurir Tanpa Profil',
            'username' => 'KUR-TANPA-PROFIL',
            'email' => 'kurir_tanpa_profil@example.com',
            'password' => Hash::make('password123'),
            'role' => 'kurir',
            'force_change_password' => false,
            'is_active' => true,
        ]);

        $token = $user->createToken('kurir-app')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/kurir/cod')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }
}