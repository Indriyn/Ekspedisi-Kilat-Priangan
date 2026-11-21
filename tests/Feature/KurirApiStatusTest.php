<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\Penugasan;
use App\Models\RiwayatStatus;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KurirApiStatusTest extends TestCase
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
            'nomor_resi' => 'TEST-STATUS-' . strtoupper(uniqid()),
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
            'username' => 'admin_api_status',
            'email' => 'admin_api_status@example.com',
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

    public function test_kurir_dapat_menandai_paket_sebagai_terkirim(): void
    {
        $kurir = $this->buatKurir();
        $paket = $this->buatPaket();

        $penugasan = $this->buatPenugasan($paket, $kurir);

        $this->withToken($this->tokenKurir($kurir))
            ->putJson('/api/kurir/paket/' . $paket->id . '/terkirim')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status_paket', 'Terkirim');

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Terkirim',
        ]);

        $this->assertDatabaseMissing('penugasan', [
            'id' => $penugasan->id,
            'tanggal_selesai' => null,
        ]);

        $this->assertDatabaseHas('riwayat_status', [
            'paket_id' => $paket->id,
            'actor_user_id' => $kurir->user_id,
            'status' => 'Terkirim',
        ]);
    }

    public function test_kurir_dapat_menambahkan_catatan_saat_menandai_terkirim(): void
    {
        $kurir = $this->buatKurir();
        $paket = $this->buatPaket();

        $this->buatPenugasan($paket, $kurir);

        $this->withToken($this->tokenKurir($kurir))
            ->putJson('/api/kurir/paket/' . $paket->id . '/terkirim', [
                'catatan' => 'Paket diterima langsung oleh penerima.',
            ])
            ->assertOk();

        $this->assertDatabaseHas('riwayat_status', [
            'paket_id' => $paket->id,
            'status' => 'Terkirim',
            'catatan' => 'Paket diterima langsung oleh penerima.',
        ]);
    }

    public function test_kurir_dapat_melaporkan_gagal_kirim(): void
    {
        $kurir = $this->buatKurir();
        $paket = $this->buatPaket();

        $penugasan = $this->buatPenugasan($paket, $kurir);

        $this->withToken($this->tokenKurir($kurir))
            ->putJson('/api/kurir/paket/' . $paket->id . '/gagal-kirim', [
                'catatan' => 'Penerima tidak berada di alamat.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status_paket', 'Gagal Kirim')
            ->assertJsonPath('data.jumlah_gagal', 1);

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Gagal Kirim',
            'jumlah_gagal' => 1,
        ]);

        $this->assertDatabaseMissing('penugasan', [
            'id' => $penugasan->id,
            'tanggal_selesai' => null,
        ]);

        $this->assertDatabaseHas('riwayat_status', [
            'paket_id' => $paket->id,
            'actor_user_id' => $kurir->user_id,
            'status' => 'Gagal Kirim',
            'catatan' => 'Penerima tidak berada di alamat.',
        ]);
    }

    public function test_gagal_kirim_wajib_memiliki_catatan(): void
    {
        $kurir = $this->buatKurir();
        $paket = $this->buatPaket();

        $this->buatPenugasan($paket, $kurir);

        $this->withToken($this->tokenKurir($kurir))
            ->putJson('/api/kurir/paket/' . $paket->id . '/gagal-kirim', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['catatan']);

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Dikirim',
            'jumlah_gagal' => 0,
        ]);
    }

    public function test_kurir_lain_tidak_dapat_mengubah_status_paket(): void
    {
        $kurirSaya = $this->buatKurir();
        $kurirLain = $this->buatKurir();

        $paket = $this->buatPaket();
        $this->buatPenugasan($paket, $kurirLain);

        $this->withToken($this->tokenKurir($kurirSaya))
            ->putJson('/api/kurir/paket/' . $paket->id . '/terkirim')
            ->assertUnprocessable();

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Dikirim',
        ]);
    }

    public function test_paket_yang_bukan_berstatus_dikirim_tidak_dapat_diubah(): void
    {
        $kurir = $this->buatKurir();

        $paket = $this->buatPaket([
            'status_paket' => 'Transit',
        ]);

        $this->buatPenugasan($paket, $kurir);

        $this->withToken($this->tokenKurir($kurir))
            ->putJson('/api/kurir/paket/' . $paket->id . '/terkirim')
            ->assertUnprocessable();

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Transit',
        ]);
    }

    public function test_gagal_kirim_kedua_dapat_dicatat(): void
    {
        $kurir = $this->buatKurir();

        $paket = $this->buatPaket([
            'jumlah_gagal' => 1,
        ]);

        $this->buatPenugasan($paket, $kurir);

        $this->withToken($this->tokenKurir($kurir))
            ->putJson('/api/kurir/paket/' . $paket->id . '/gagal-kirim', [
                'catatan' => 'Penerima kembali tidak dapat dihubungi.',
            ])
            ->assertOk()
            ->assertJsonPath('data.jumlah_gagal', 2);

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Gagal Kirim',
            'jumlah_gagal' => 2,
        ]);
    }

    public function test_gagal_kirim_ketiga_ditolak(): void
    {
        $kurir = $this->buatKurir();

        $paket = $this->buatPaket([
            'jumlah_gagal' => 2,
        ]);

        $penugasan = $this->buatPenugasan($paket, $kurir);

        $this->withToken($this->tokenKurir($kurir))
            ->putJson('/api/kurir/paket/' . $paket->id . '/gagal-kirim', [
                'catatan' => 'Percobaan pengiriman ketiga.',
            ])
            ->assertUnprocessable();

        $this->assertDatabaseHas('paket', [
            'id' => $paket->id,
            'status_paket' => 'Dikirim',
            'jumlah_gagal' => 2,
        ]);

        $this->assertDatabaseHas('penugasan', [
            'id' => $penugasan->id,
            'tanggal_selesai' => null,
        ]);
    }

    public function test_status_paket_tidak_dapat_diubah_tanpa_token(): void
    {
        $kurir = $this->buatKurir();

        $paket = $this->buatPaket();
        $this->buatPenugasan($paket, $kurir);

        $this->putJson('/api/kurir/paket/' . $paket->id . '/terkirim')
            ->assertUnauthorized();
    }
}
