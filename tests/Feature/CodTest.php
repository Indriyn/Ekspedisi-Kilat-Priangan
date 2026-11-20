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
use Tests\TestCase;

class CodTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $manajer;
    protected Pelanggan $pelanggan;
    protected Zona $zona;
    protected Kurir $kurir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->buatUser(
            'admin',
            'admin_cod_test'
        );

        $this->manajer = $this->buatUser(
            'manajer',
            'manajer_cod_test'
        );

        $userKurir = $this->buatUser(
            'kurir',
            'kurir_cod_test'
        );

        $this->pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'PENGIRIM COD',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);

        $this->zona = Zona::create([
            'nama_zona' => 'Zona 1',
            'keterangan' => 'Bandung Raya',
        ]);

        $this->kurir = Kurir::create([
            'user_id' => $userKurir->id,
            'kode_kurir' => 'KUR-COD-001',
            'no_telepon' => '081234567891',
            'alamat' => 'Bandung',
        ]);
    }

    private function buatUser(
        string $role,
        string $username
    ): User {
        return User::create([
            'name' => ucfirst($role) . ' Pengujian',
            'username' => $username,
            'email' => $username . '@example.com',
            'password' => Hash::make('password123'),
            'role' => $role,
            'force_change_password' => false,
            'is_active' => true,
        ]);
    }

    private function buatPaket(
        bool $cod = true,
        string $status = 'Terkirim',
        int $nilaiCod = 100000
    ): Paket {
        return Paket::create([
            'pelanggan_id' => $this->pelanggan->id,
            'nomor_resi' => 'COD-' . uniqid(),
            'nama_penerima' => 'PENERIMA COD',
            'no_telepon_penerima' => '081298765432',
            'kota_tujuan' => 'Bandung',
            'alamat_tujuan' => 'Alamat Pengujian',
            'zona_id' => $this->zona->id,
            'zona_manual' => false,
            'berat_aktual' => 1,
            'berat_tagih' => 1,
            'jenis_layanan' => 'Reguler',
            'tarif_per_kg_snapshot' => 8000,
            'ongkir' => 8000,
            'is_cod' => $cod,
            'nilai_cod' => $cod ? $nilaiCod : 0,
            'biaya_cod' => $cod ? max(2000, (int) ceil($nilaiCod * 0.02)) : 0,
            'jumlah_gagal' => 0,
            'perlu_verifikasi' => false,
            'status_paket' => $status,
            'tanggal_masuk' => now()->toDateString(),
        ]);
    }

    private function buatPenugasan(Paket $paket): void
    {
        Penugasan::create([
            'paket_id' => $paket->id,
            'kurir_id' => $this->kurir->id,
            'admin_user_id' => $this->admin->id,
            'tanggal_penugasan' => now(),
            'tanggal_selesai' => now(),
        ]);
    }

    public function test_admin_dapat_melihat_daftar_paket_cod_terkirim(): void
    {
        $paket = $this->buatPaket();

        $this->buatPenugasan($paket);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.cod.index'));

        $response->assertOk();
        $response->assertSee($paket->nomor_resi);
        $response->assertSee('100.000');
    }

    public function test_admin_dapat_mencatat_setoran_cod_penuh(): void
    {
        $paket = $this->buatPaket(
            true,
            'Terkirim',
            150000
        );

        $this->buatPenugasan($paket);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.cod.setor', $paket));

        $response->assertRedirect(route('admin.cod.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('setoran_cod', [
            'paket_id' => $paket->id,
            'admin_user_id' => $this->admin->id,
            'jumlah_setoran' => 150000,
        ]);
    }

    public function test_paket_non_cod_tidak_dapat_disetorkan(): void
    {
        $paket = $this->buatPaket(false);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.cod.setor', $paket));

        $response->assertSessionHasErrors('cod');

        $this->assertDatabaseMissing('setoran_cod', [
            'paket_id' => $paket->id,
        ]);
    }

    public function test_paket_belum_terkirim_tidak_dapat_disetorkan(): void
    {
        $paket = $this->buatPaket(
            true,
            'Dikirim'
        );

        $response = $this->actingAs($this->admin)
            ->post(route('admin.cod.setor', $paket));

        $response->assertSessionHasErrors('cod');

        $this->assertDatabaseMissing('setoran_cod', [
            'paket_id' => $paket->id,
        ]);
    }

    public function test_setoran_cod_tidak_dapat_dicatat_dua_kali(): void
    {
        $paket = $this->buatPaket();

        SetoranCod::create([
            'paket_id' => $paket->id,
            'admin_user_id' => $this->admin->id,
            'jumlah_setoran' => $paket->nilai_cod,
            'tanggal_setoran' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.cod.setor', $paket));

        $response->assertSessionHasErrors('cod');

        $this->assertDatabaseCount('setoran_cod', 1);
    }

    public function test_manajer_dapat_melihat_rekap_cod_per_kurir(): void
    {
        $paket = $this->buatPaket(
            true,
            'Terkirim',
            100000
        );

        $this->buatPenugasan($paket);

        $response = $this->actingAs($this->manajer)
            ->get(route('manajer.cod.rekap'));

        $response->assertOk();
        $response->assertSee('KUR-COD-001');
        $response->assertSee('100.000');
        $response->assertSee('Belum Disetorkan');
    }

    public function test_admin_tidak_dapat_membuka_rekap_cod_manajer(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('manajer.cod.rekap'));

        $response->assertForbidden();
    }

    public function test_manajer_tidak_dapat_mencatat_setoran_cod(): void
    {
        $paket = $this->buatPaket();

        $response = $this->actingAs($this->manajer)
            ->post(route('admin.cod.setor', $paket));

        $response->assertForbidden();

        $this->assertDatabaseMissing('setoran_cod', [
            'paket_id' => $paket->id,
        ]);
    }
}