<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Pelanggan;
use App\Models\User;
use App\Models\Paket;
use App\Models\Penugasan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Pengujian',
            'username' => 'admin_test',
            'email' => 'admin_test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'force_change_password' => false,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);
    }

    private function buatPaket(
        Pelanggan $pelanggan,
        string $status = 'Diterima'
    ): Paket {
        return Paket::create([
            'pelanggan_id' => $pelanggan->id,
            'nomor_resi' => 'TEST-RESI-' . uniqid(),
            'nama_penerima' => 'Penerima Pengujian',
            'no_telepon_penerima' => '081234567890',
            'kota_tujuan' => 'Bandung',
            'alamat_tujuan' => 'Alamat Pengujian',
            'berat_aktual' => 1,
            'berat_tagih' => 1,
            'jenis_layanan' => 'Reguler',
            'tarif_per_kg_snapshot' => 8000,
            'ongkir' => 8000,
            'is_cod' => false,
            'biaya_cod' => 0,
            'jumlah_gagal' => 0,
            'perlu_verifikasi' => false,
            'status_paket' => $status,
            'tanggal_masuk' => now()->toDateString(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PENGUJIAN PELANGGAN
    |--------------------------------------------------------------------------
    */

    public function test_admin_dapat_membuka_daftar_pelanggan(): void
    {
        Pelanggan::create([
            'nama_pelanggan' => 'TEST PELANGGAN SATU',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);

        $response = $this->get(route('admin.pelanggan.index'));

        $response->assertOk();
        $response->assertSee('TEST PELANGGAN SATU');
    }

    public function test_admin_dapat_mencari_pelanggan(): void
    {
        Pelanggan::create([
            'nama_pelanggan' => 'PELANGGAN TARGET',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);

        Pelanggan::create([
            'nama_pelanggan' => 'PELANGGAN LAIN',
            'no_telepon' => '081234567891',
            'alamat' => 'Garut',
        ]);

        $response = $this->get(
            route('admin.pelanggan.index', ['search' => 'TARGET'])
        );

        $response->assertOk();
        $response->assertSee('PELANGGAN TARGET');
        $response->assertDontSee('PELANGGAN LAIN');
    }

    public function test_pagination_pelanggan_berfungsi(): void
    {
        foreach (range(1, 12) as $i) {
            Pelanggan::create([
                'nama_pelanggan' => 'PELANGGAN ' . $i,
                'no_telepon' => '08123456' . str_pad($i, 4, '0', STR_PAD_LEFT),
                'alamat' => 'Alamat ' . $i,
            ]);
        }

        $response = $this->get(route('admin.pelanggan.index'));

        $response->assertOk();
        $response->assertSee('page=2', false);
    }

    public function test_admin_dapat_menambahkan_pelanggan(): void
    {
        $response = $this->post(route('admin.pelanggan.store'), [
            'nama_pelanggan' => 'TEST PELANGGAN BARU',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);

        $response->assertRedirect(route('admin.pelanggan.index'));

        $this->assertDatabaseHas('pelanggan', [
            'nama_pelanggan' => 'TEST PELANGGAN BARU',
            'no_telepon' => '081234567890',
        ]);
    }

    public function test_validasi_pelanggan_menolak_data_kosong(): void
    {
        $response = $this->post(route('admin.pelanggan.store'), [
            'nama_pelanggan' => '',
            'no_telepon' => '',
            'alamat' => '',
        ]);

        $response->assertSessionHasErrors([
            'nama_pelanggan',
            'no_telepon',
            'alamat',
        ]);

        $this->assertDatabaseCount('pelanggan', 0);
    }

    public function test_validasi_pelanggan_menolak_nomor_telepon_tidak_valid(): void
    {
        $response = $this->post(route('admin.pelanggan.store'), [
            'nama_pelanggan' => 'TEST PELANGGAN',
            'no_telepon' => 'ABC123',
            'alamat' => 'Bandung',
        ]);

        $response->assertSessionHasErrors('no_telepon');
    }

    public function test_admin_dapat_mengedit_pelanggan(): void
    {
        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'PELANGGAN LAMA',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);

        $response = $this->put(
            route('admin.pelanggan.update', $pelanggan->id),
            [
                'nama_pelanggan' => 'PELANGGAN BARU',
                'no_telepon' => '081234567899',
                'alamat' => 'Garut',
            ]
        );

        $response->assertRedirect(route('admin.pelanggan.index'));

        $this->assertDatabaseHas('pelanggan', [
            'id' => $pelanggan->id,
            'nama_pelanggan' => 'PELANGGAN BARU',
            'no_telepon' => '081234567899',
            'alamat' => 'Garut',
        ]);
    }

    public function test_admin_dapat_menghapus_pelanggan_tanpa_paket(): void
    {
        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'PELANGGAN HAPUS',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);

        $response = $this->delete(
            route('admin.pelanggan.destroy', $pelanggan->id)
        );

        $response->assertRedirect(route('admin.pelanggan.index'));

        $this->assertDatabaseMissing('pelanggan', [
            'id' => $pelanggan->id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PENGUJIAN KURIR
    |--------------------------------------------------------------------------
    */

    private function buatKurir(string $suffix = '001'): Kurir
    {
        $user = User::create([
            'name' => 'TEST KURIR ' . $suffix,
            'username' => 'kurir_test_' . $suffix,
            'email' => 'kurir_test_' . $suffix . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'kurir',
            'force_change_password' => true,
            'is_active' => true,
        ]);

        return Kurir::create([
            'user_id' => $user->id,
            'kode_kurir' => 'TEST-KUR-' . $suffix,
            'no_telepon' => '08123456' . str_pad($suffix, 4, '0', STR_PAD_LEFT),
            'alamat' => 'Bandung',
        ]);
    }

    public function test_admin_dapat_membuka_daftar_kurir(): void
    {
        $kurir = $this->buatKurir();

        $response = $this->get(route('admin.kurir.index'));

        $response->assertOk();
        $response->assertSee($kurir->kode_kurir);
        $response->assertSee('TEST KURIR 001');
    }

    public function test_admin_dapat_mencari_kurir(): void
    {
        $this->buatKurir('001');
        $this->buatKurir('002');

        $response = $this->get(
            route('admin.kurir.index', ['search' => 'TEST KURIR 001'])
        );

        $response->assertOk();
        $response->assertSee('TEST KURIR 001');
        $response->assertDontSee('TEST KURIR 002');
    }

    public function test_pagination_kurir_berfungsi(): void
    {
        foreach (range(1, 12) as $i) {
            $this->buatKurir(str_pad((string) $i, 3, '0', STR_PAD_LEFT));
        }

        $response = $this->get(route('admin.kurir.index'));

        $response->assertOk();
        $response->assertSee('page=2', false);
    }

    public function test_admin_dapat_menambahkan_kurir(): void
    {
        $response = $this->post(route('admin.kurir.store'), [
            'nama' => 'TEST KURIR BARU',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.kurir.index'));

        $user = User::where('name', 'TEST KURIR BARU')->first();

        $this->assertNotNull($user);
        $this->assertEquals('kurir', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->force_change_password);
        $this->assertTrue(Hash::check('password123', $user->password));

        $this->assertDatabaseHas('kurir', [
            'user_id' => $user->id,
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);
    }

    public function test_validasi_kurir_menolak_password_pendek(): void
    {
        $response = $this->post(route('admin.kurir.store'), [
            'nama' => 'TEST KURIR',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
            'password' => '123',
        ]);

        $response->assertSessionHasErrors('password');

        $this->assertDatabaseCount('kurir', 0);
    }

    public function test_admin_dapat_mengedit_kurir(): void
    {
        $kurir = $this->buatKurir();

        $response = $this->put(
            route('admin.kurir.update', $kurir->id),
            [
                'nama' => 'NAMA KURIR DIPERBARUI',
                'no_telepon' => '081234567899',
                'alamat' => 'Garut',
            ]
        );

        $response->assertRedirect(route('admin.kurir.index'));

        $this->assertDatabaseHas('users', [
            'id' => $kurir->user_id,
            'name' => 'NAMA KURIR DIPERBARUI',
        ]);

        $this->assertDatabaseHas('kurir', [
            'id' => $kurir->id,
            'no_telepon' => '081234567899',
            'alamat' => 'Garut',
        ]);
    }

    public function test_admin_dapat_menonaktifkan_dan_mengaktifkan_kurir(): void
    {
        $kurir = $this->buatKurir();

        $this->patch(route('admin.kurir.status', $kurir->id));

        $this->assertDatabaseHas('users', [
            'id' => $kurir->user_id,
            'is_active' => false,
        ]);

        $this->patch(route('admin.kurir.status', $kurir->id));

        $this->assertDatabaseHas('users', [
            'id' => $kurir->user_id,
            'is_active' => true,
        ]);
    }

    public function test_kurir_yang_masih_membawa_paket_tidak_dapat_dinonaktifkan(): void
    {
        $kurir = $this->buatKurir();

        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'PELANGGAN PENGUJIAN',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);

        $paket = $this->buatPaket($pelanggan, 'Dikirim');

        $penugasan = Penugasan::create([
            'paket_id' => $paket->id,
            'kurir_id' => $kurir->id,
            'admin_user_id' => $this->admin->id,
            'tanggal_penugasan' => now(),
            'tanggal_selesai' => null,
        ]);

        $response = $this->patch(
            route('admin.kurir.status', $kurir->id)
        );

        $response->assertSessionHas(
            'error',
            'Kurir tidak dapat dinonaktifkan karena masih memiliki paket berstatus Dikirim.'
        );

        $this->assertDatabaseHas('users', [
            'id' => $kurir->user_id,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('penugasan', [
            'id' => $penugasan->id,
            'tanggal_selesai' => null,
        ]);
    }

    public function test_admin_dapat_mereset_password_kurir(): void
    {
        $kurir = $this->buatKurir();

        $response = $this->patch(
            route('admin.kurir.reset-password', $kurir->id),
            [
                'password' => 'password_baru123',
                'password_confirmation' => 'password_baru123',
            ]
        );

        $response->assertSessionHasNoErrors();

        $user = User::findOrFail($kurir->user_id);

        $this->assertTrue(
            Hash::check('password_baru123', $user->password)
        );

        $this->assertTrue($user->force_change_password);
    }

    public function test_reset_password_kurir_menolak_konfirmasi_yang_tidak_cocok(): void
    {
        $kurir = $this->buatKurir();

        $response = $this->patch(
            route('admin.kurir.reset-password', $kurir->id),
            [
                'password' => 'password_baru123',
                'password_confirmation' => 'password_salah',
            ]
        );

        $response->assertSessionHasErrors('password');
    }
}