<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\Penugasan;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KurirApiPaketTest extends TestCase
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
            'nomor_resi' => 'TEST-API-' . strtoupper(uniqid()),
            'nama_penerima' => 'PENERIMA API',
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
            'is_cod' => false,
            'nilai_cod' => 0,
            'biaya_cod' => 0,
            'jumlah_gagal' => 0,
            'perlu_verifikasi' => false,
            'status_paket' => 'Dikirim',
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
            'username' => 'admin_api_paket',
            'email' => 'admin_api_paket@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'force_change_password' => false,
            'is_active' => true,
        ]);

        $this->pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'PENGIRIM API',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);

        $this->zona = Zona::create([
            'nama_zona' => 'Zona 1',
            'keterangan' => 'Zona pengujian API',
        ]);
    }

    public function test_kurir_hanya_melihat_paket_tugas_aktif_miliknya(): void
    {
        $kurirSaya = $this->buatKurir();
        $kurirLain = $this->buatKurir();

        $paketSaya = $this->buatPaket();
        $this->buatPenugasan($paketSaya, $kurirSaya);

        $paketKurirLain = $this->buatPaket();
        $this->buatPenugasan($paketKurirLain, $kurirLain);

        $paketSelesai = $this->buatPaket();
        $this->buatPenugasan(
            $paketSelesai,
            $kurirSaya,
            now()->toDateTimeString()
        );

        $paketBukanDikirim = $this->buatPaket([
            'status_paket' => 'Transit',
        ]);
        $this->buatPenugasan($paketBukanDikirim, $kurirSaya);

        $this->withToken($this->tokenKurir($kurirSaya))
            ->getJson('/api/kurir/paket')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment([
                'nomor_resi' => $paketSaya->nomor_resi,
            ])
            ->assertJsonMissing([
                'nomor_resi' => $paketKurirLain->nomor_resi,
            ])
            ->assertJsonMissing([
                'nomor_resi' => $paketSelesai->nomor_resi,
            ])
            ->assertJsonMissing([
                'nomor_resi' => $paketBukanDikirim->nomor_resi,
            ]);
    }

    public function test_kurir_dapat_melihat_detail_paket_miliknya(): void
    {
        $kurir = $this->buatKurir();

        $paket = $this->buatPaket();
        $this->buatPenugasan($paket, $kurir);

        $this->withToken($this->tokenKurir($kurir))
            ->getJson('/api/kurir/paket/' . $paket->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nomor_resi', $paket->nomor_resi)
            ->assertJsonPath('data.nama_penerima', 'PENERIMA API')
            ->assertJsonPath('data.status_paket', 'Dikirim');
    }

    public function test_kurir_tidak_dapat_melihat_detail_paket_kurir_lain(): void
    {
        $kurirSaya = $this->buatKurir();
        $kurirLain = $this->buatKurir();

        $paket = $this->buatPaket();
        $this->buatPenugasan($paket, $kurirLain);

        $this->withToken($this->tokenKurir($kurirSaya))
            ->getJson('/api/kurir/paket/' . $paket->id)
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_kurir_tidak_dapat_melihat_detail_paket_yang_penugasannya_selesai(): void
    {
        $kurir = $this->buatKurir();

        $paket = $this->buatPaket();
        $this->buatPenugasan(
            $paket,
            $kurir,
            now()->toDateTimeString()
        );

        $this->withToken($this->tokenKurir($kurir))
            ->getJson('/api/kurir/paket/' . $paket->id)
            ->assertNotFound();
    }

    public function test_kurir_wajib_mengganti_password_pertama_sebelum_melihat_paket(): void
    {
        $kurir = $this->buatKurir(
            aktif: true,
            wajibGantiPassword: true
        );

        $paket = $this->buatPaket();
        $this->buatPenugasan($paket, $kurir);

        $this->withToken($this->tokenKurir($kurir))
            ->getJson('/api/kurir/paket')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_detail_paket_tidak_dapat_diakses_tanpa_token(): void
    {
        $kurir = $this->buatKurir();

        $paket = $this->buatPaket();
        $this->buatPenugasan($paket, $kurir);

        $this->getJson('/api/kurir/paket/' . $paket->id)
            ->assertUnauthorized();
    }

    public function test_daftar_paket_tidak_dapat_diakses_tanpa_token(): void
    {
        $this->getJson('/api/kurir/paket')
            ->assertUnauthorized();
    }

    public function test_kurir_nonaktif_tidak_dapat_mengakses_daftar_paket(): void
    {
        $kurir = $this->buatKurir();

        $token = $this->tokenKurir($kurir);

        $kurir->user->update([
            'is_active' => false,
        ]);

        $this->withToken($token)
            ->getJson('/api/kurir/paket')
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Akun kurir tidak aktif.');
    }

}
