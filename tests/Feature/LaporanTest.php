<?php

namespace Tests\Feature;

use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $manajer;
    protected Pelanggan $pelanggan;
    protected Zona $zona1;
    protected Zona $zona2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->buatUser('admin', 'admin_laporan_test');
        $this->manajer = $this->buatUser('manajer', 'manajer_laporan_test');

        $this->pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'PENGIRIM LAPORAN',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);

        $this->zona1 = Zona::create([
            'nama_zona' => 'Zona 1',
            'keterangan' => 'Bandung Raya',
        ]);

        $this->zona2 = Zona::create([
            'nama_zona' => 'Zona 2',
            'keterangan' => 'Jawa Barat',
        ]);
    }

    private function buatUser(string $role, string $username): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Laporan',
            'username' => $username,
            'email' => $username . '@example.com',
            'password' => Hash::make('password123'),
            'role' => $role,
            'force_change_password' => false,
            'is_active' => true,
        ]);
    }

    private function buatPaket(
        string $resi,
        string $status,
        string $tanggalMasuk,
        Zona $zona,
        int $ongkir,
        int $biayaCod = 0
    ): Paket {
        return Paket::create([
            'pelanggan_id' => $this->pelanggan->id,
            'nomor_resi' => $resi,
            'nama_penerima' => 'PENERIMA LAPORAN',
            'no_telepon_penerima' => '081298765432',
            'kota_tujuan' => 'Bandung',
            'alamat_tujuan' => 'Alamat Pengujian',
            'zona_id' => $zona->id,
            'zona_manual' => false,
            'berat_aktual' => 1,
            'berat_tagih' => 1,
            'jenis_layanan' => 'Reguler',
            'tarif_per_kg_snapshot' => $ongkir,
            'ongkir' => $ongkir,
            'is_cod' => $biayaCod > 0,
            'nilai_cod' => $biayaCod > 0 ? 100000 : 0,
            'biaya_cod' => $biayaCod,
            'jumlah_gagal' => 0,
            'perlu_verifikasi' => false,
            'status_paket' => $status,
            'tanggal_masuk' => $tanggalMasuk,
        ]);
    }

    public function test_manajer_dapat_melihat_laporan_pengiriman_berdasarkan_status(): void
    {
        $this->buatPaket(
            'LAP-001',
            'Diterima',
            '2026-11-05',
            $this->zona1,
            8000
        );

        $this->buatPaket(
            'LAP-002',
            'Terkirim',
            '2026-11-10',
            $this->zona1,
            8000
        );

        $this->buatPaket(
            'LAP-003',
            'Retur',
            '2026-11-20',
            $this->zona2,
            12000
        );

        $response = $this->actingAs($this->manajer)
            ->get(route('manajer.laporan.pengiriman', [
                'tanggal_mulai' => '2026-11-01',
                'tanggal_akhir' => '2026-11-15',
            ]));

        $response->assertOk();
        $response->assertSee('Total Paket Masuk');
        $response->assertSee('2');
        $response->assertSee('Diterima');
        $response->assertSee('Terkirim');
        $response->assertDontSee('LAP-003');
    }

    public function test_status_dengan_jumlah_nol_tetap_ditampilkan(): void
    {
        $response = $this->actingAs($this->manajer)
            ->get(route('manajer.laporan.pengiriman'));

        $response->assertOk();
        $response->assertSee('Diterima');
        $response->assertSee('Transit');
        $response->assertSee('Dikirim');
        $response->assertSee('Terkirim');
        $response->assertSee('Gagal Kirim');
        $response->assertSee('Retur');
    }

    public function test_manajer_dapat_melihat_pendapatan_per_zona(): void
    {
        $this->buatPaket(
            'LAP-Z1-001',
            'Diterima',
            '2026-11-05',
            $this->zona1,
            8000,
            2000
        );

        $this->buatPaket(
            'LAP-Z1-002',
            'Dikirim',
            '2026-11-10',
            $this->zona1,
            8000
        );

        $this->buatPaket(
            'LAP-Z2-001',
            'Retur',
            '2026-11-12',
            $this->zona2,
            12000,
            3000
        );

        $response = $this->actingAs($this->manajer)
            ->get(route('manajer.laporan.pendapatan-zona', [
                'tanggal_mulai' => '2026-11-01',
                'tanggal_akhir' => '2026-11-30',
            ]));

        $response->assertOk();

        // Zona 1: ongkir 16.000 + COD 2.000.
        $response->assertSee('18.000');

        // Zona 2: ongkir 12.000 + COD 3.000.
        $response->assertSee('15.000');

        // Total pendapatan: 33.000.
        $response->assertSee('33.000');

        $response->assertSee('Zona 1');
        $response->assertSee('Zona 2');
    }

    public function test_pendapatan_menghitung_semua_status_paket(): void
    {
        $this->buatPaket(
            'LAP-STATUS-001',
            'Retur',
            '2026-11-10',
            $this->zona1,
            8000,
            2000
        );

        $response = $this->actingAs($this->manajer)
            ->get(route('manajer.laporan.pendapatan-zona', [
                'tanggal_mulai' => '2026-11-01',
                'tanggal_akhir' => '2026-11-30',
            ]));

        $response->assertOk();
        $response->assertSee('10.000');
    }

    public function test_filter_laporan_menolak_tanggal_akhir_sebelum_tanggal_mulai(): void
    {
        $response = $this->actingAs($this->manajer)
            ->get(route('manajer.laporan.pengiriman', [
                'tanggal_mulai' => '2026-11-20',
                'tanggal_akhir' => '2026-11-01',
            ]));

        $response->assertSessionHasErrors('tanggal_akhir');
    }

    public function test_admin_tidak_dapat_membuka_laporan_pengiriman(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('manajer.laporan.pengiriman'));

        $response->assertForbidden();
    }

    public function test_admin_tidak_dapat_membuka_laporan_pendapatan_zona(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('manajer.laporan.pendapatan-zona'));

        $response->assertForbidden();
    }

    public function test_pengunjung_tanpa_login_tidak_dapat_membuka_laporan(): void
    {
        $this->get(route('manajer.laporan.pengiriman'))
            ->assertRedirect(route('login'));

        $this->get(route('manajer.laporan.pendapatan-zona'))
            ->assertRedirect(route('login'));
    }
}
