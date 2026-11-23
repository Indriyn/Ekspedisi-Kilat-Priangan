<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class KurirImportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'name' => 'Admin Pengujian',
            'username' => 'admin-test',
            'email' => 'admin-test@example.com',
            'role' => 'admin',
            'is_active' => true,
            'force_change_password' => false,
        ]);
    }

    private function uploadCsv(string $content)
    {
        return UploadedFile::fake()->createWithContent(
            'kurir.csv',
            $content
        );
    }

    public function test_admin_dapat_mengimpor_kurir_baru(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.kurir.import'), [
            'file_csv' => $this->uploadCsv(
                "kode,nama,telepon\nKUR-01,Budi Santoso,081234567890\n"
            ),
        ]);

        $response->assertRedirect(route('admin.kurir.import'));
        $response->assertSessionHas('import_result');

        $this->assertDatabaseHas('users', [
            'username' => 'KUR-01',
            'role' => 'kurir',
            'force_change_password' => true,
        ]);

        $this->assertDatabaseHas('kurir', [
            'no_telepon' => '081234567890',
        ]);
    }

    public function test_nomor_telepon_format_62_dinormalisasi(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.kurir.import'), [
            'file_csv' => $this->uploadCsv(
                "kode,nama,telepon\nKUR-02,Budi Santoso,+6281234567890\n"
            ),
        ]);

        $this->assertDatabaseHas('kurir', [
            'no_telepon' => '081234567890',
        ]);
    }

    public function test_kode_kurir_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.kurir.import'), [
            'file_csv' => $this->uploadCsv(
                "kode,nama,telepon\nSALAH-01,Budi,081234567890\n"
            ),
        ]);

        $response->assertSessionHas('import_result', function ($result) {
            return $result['gagal'] === 1;
        });
    }

    public function test_nomor_telepon_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.kurir.import'), [
            'file_csv' => $this->uploadCsv(
                "kode,nama,telepon\nKUR-03,Budi,12345\n"
            ),
        ]);

        $response->assertSessionHas('import_result', function ($result) {
            return $result['gagal'] === 1;
        });
    }

    public function test_kode_duplikat_dalam_csv_dihitung_sudah_ada(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.kurir.import'), [
            'file_csv' => $this->uploadCsv(
                "kode,nama,telepon\n" .
                "KUR-04,Budi,081234567890\n" .
                "KUR-04,Andi,081234567891\n"
            ),
        ]);

        $response->assertSessionHas('import_result', function ($result) {
            return $result['berhasil'] === 1
                && $result['sudah_ada'] === 1;
        });
    }

    public function test_kurir_lama_dikenali_dari_nomor_telepon(): void
    {
        $this->actingAs($this->admin());

        $user = User::factory()->create([
            'role' => 'kurir',
            'username' => 'KUR-LAMA',
        ]);

        $kurir = $user->kurir()->create([
            'kode_kurir' => 'KUR-099-2026',
            'no_telepon' => '081234567890',
            'alamat' => null,
        ]);

        $response = $this->post(route('admin.kurir.import'), [
            'file_csv' => $this->uploadCsv(
                "kode,nama,telepon\nKUR-05,Budi,081234567890\n"
            ),
        ]);

        $response->assertSessionHas('import_result', function ($result) {
            return $result['sudah_ada'] === 1;
        });

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'username' => 'KUR-05',
        ]);

        $this->assertDatabaseHas('kurir', [
            'id' => $kurir->id,
            'no_telepon' => '081234567890',
        ]);
    }

    public function test_csv_tanpa_kolom_wajib_ditolak(): void
    {
        $this->actingAs($this->admin());

        $response = $this->post(route('admin.kurir.import'), [
            'file_csv' => $this->uploadCsv(
                "kode,nama\nKUR-06,Budi\n"
            ),
        ]);

        $response->assertSessionHasErrors('file_csv');
    }
}
