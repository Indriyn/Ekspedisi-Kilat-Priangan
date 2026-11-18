<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PelangganImportTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        return User::create([
            'name' => 'Admin Pengujian',
            'username' => 'adminuji',
            'email' => 'adminuji@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'force_change_password' => false,
            'is_active' => true,
        ]);
    }

    public function test_admin_dapat_mengimpor_pelanggan_dan_normalisasi_telepon(): void
    {
        $this->actingAs($this->buatAdmin());

        $csv = implode("\n", [
            'nama,telepon,alamat,kota',
            'BUDI SANTOSO,+6281234567890,Jalan Merdeka,Bandung',
        ]);

        $response = $this->post(route('admin.pelanggan.import.process'), [
            'file_csv' => UploadedFile::fake()
                ->createWithContent('pelanggan.csv', $csv),
        ]);

        $response->assertRedirect(route('admin.pelanggan.import'));

        $response->assertSessionHas('import_result', function ($hasil) {
            return $hasil['berhasil'] === 1
                && $hasil['duplikat'] === 0
                && $hasil['gagal'] === 0;
        });

        $this->assertDatabaseHas('pelanggan', [
            'nama_pelanggan' => 'Budi Santoso',
            'no_telepon' => '081234567890',
            'alamat' => 'Jalan Merdeka',
            'kota' => 'Bandung',
        ]);
    }

    public function test_nomor_telepon_duplikat_dilewati(): void
    {
        $this->actingAs($this->buatAdmin());

        $csv = implode("\n", [
            'nama,telepon,alamat,kota',
            'BUDI SANTOSO,081234567890,Jalan Merdeka,Bandung',
            'BUDI SANTOSO,+6281234567890,Jalan Merdeka,Bandung',
        ]);

        $response = $this->post(route('admin.pelanggan.import.process'), [
            'file_csv' => UploadedFile::fake()
                ->createWithContent('pelanggan.csv', $csv),
        ]);

        $response->assertSessionHas('import_result', function ($hasil) {
            return $hasil['berhasil'] === 1
                && $hasil['duplikat'] === 1
                && $hasil['gagal'] === 0;
        });

        $this->assertDatabaseCount('pelanggan', 1);
    }

    public function test_data_tidak_valid_dilewati_dan_dilaporkan(): void
    {
        $this->actingAs($this->buatAdmin());

        $csv = implode("\n", [
            'nama,telepon,alamat,kota',
            'BUDI SANTOSO,081234567890,Jalan Merdeka,Bandung',
            'NAMA SALAH,abc,Jalan Mawar,Bandung',
        ]);

        $response = $this->post(route('admin.pelanggan.import.process'), [
            'file_csv' => UploadedFile::fake()
                ->createWithContent('pelanggan.csv', $csv),
        ]);

        $response->assertSessionHas('import_result', function ($hasil) {
            return $hasil['berhasil'] === 1
                && $hasil['duplikat'] === 0
                && $hasil['gagal'] === 1
                && count($hasil['detail_gagal']) === 1;
        });

        $this->assertDatabaseCount('pelanggan', 1);
    }

    public function test_pengunjung_tanpa_login_tidak_dapat_membuka_halaman_import(): void
    {
        $response = $this->get(route('admin.pelanggan.import'));

        $response->assertRedirect(route('login'));
    }

    public function test_import_ulang_file_yang_sama_tidak_membuat_pelanggan_ganda(): void
    {
        $this->actingAs($this->buatAdmin());

        $csv = implode("\n", [
            'nama,telepon,alamat,kota',
            'BUDI SANTOSO,081234567890,Jalan Merdeka,Bandung',
        ]);

        $this->post(route('admin.pelanggan.import.process'), [
            'file_csv' => UploadedFile::fake()
                ->createWithContent('pelanggan.csv', $csv),
        ]);

        $response = $this->post(route('admin.pelanggan.import.process'), [
            'file_csv' => UploadedFile::fake()
                ->createWithContent('pelanggan.csv', $csv),
        ]);

        $response->assertSessionHas('import_result', function ($hasil) {
            return $hasil['berhasil'] === 0
                && $hasil['duplikat'] === 1
                && $hasil['gagal'] === 0;
        });

        $this->assertDatabaseCount('pelanggan', 1);
    }
}
