<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(
        string $role = 'admin',
        bool $aktif = true
    ): User {
        $username = $role . '_' . uniqid();

        return User::create([
            'name' => 'Pengguna Pengujian',
            'username' => $username,
            'email' => $username . '@example.com',
            'password' => Hash::make('password123'),
            'role' => $role,
            'force_change_password' => false,
            'is_active' => $aktif,
        ]);
    }

    public function test_admin_dapat_login(): void
    {
        $user = $this->buatUser();

        $response = $this->post(route('login.process'), [
            'username' => $user->username,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_manajer_dapat_login(): void
    {
        $user = $this->buatUser('manajer');

        $response = $this->post(route('login.process'), [
            'username' => $user->username,
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('manajer.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_ditolak_jika_password_salah(): void
    {
        $user = $this->buatUser();

        $response = $this->post(route('login.process'), [
            'username' => $user->username,
            'password' => 'password_salah',
        ]);

        $response->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_kurir_tidak_dapat_login_melalui_web(): void
    {
        $user = $this->buatUser('kurir');

        $response = $this->post(route('login.process'), [
            'username' => $user->username,
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        $user = $this->buatUser('admin', false);

        $response = $this->post(route('login.process'), [
            'username' => $user->username,
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_admin_tidak_dapat_membuka_halaman_manajer(): void
    {
        $user = $this->buatUser('admin');

        $response = $this->actingAs($user)
            ->get(route('manajer.dashboard'));

        $response->assertForbidden();
    }

    public function test_manajer_tidak_dapat_membuka_halaman_admin(): void
    {
        $user = $this->buatUser('manajer');

        $response = $this->actingAs($user)
            ->get(route('admin.dashboard'));

        $response->assertForbidden();
    }

    public function test_manajer_tidak_dapat_mengakses_fitur_khusus_admin(): void
    {
        $user = $this->buatUser('manajer');

        $routes = [
            '/admin/paket',
            '/admin/pelanggan',
            '/admin/kurir',
            '/admin/cod',
            '/admin/penugasan',
            '/admin/tarif',
        ];

        foreach ($routes as $route) {
            $this->actingAs($user)
                ->get($route)
                ->assertForbidden();
        }
    }

    public function test_pengunjung_tidak_dapat_membuka_dashboard(): void
    {
        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_logout_mengakhiri_session(): void
    {
        $user = $this->buatUser();

        $response = $this->actingAs($user)
            ->post(route('logout'));

        $response->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_admin_dapat_membuka_halaman_ganti_password(): void
    {
        $user = $this->buatUser();

        $response = $this->actingAs($user)
            ->get(route('password.edit'));

        $response->assertOk();
    }

    public function test_manajer_dapat_membuka_halaman_ganti_password(): void
    {
        $user = $this->buatUser('manajer');

        $response = $this->actingAs($user)
            ->get(route('password.edit'));

        $response->assertOk();
    }

    public function test_admin_dapat_mengganti_password(): void
    {
        $user = $this->buatUser();

        $response = $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'password123',
                'password' => 'password_baru123',
                'password_confirmation' => 'password_baru123',
            ]);

        $response->assertRedirect(route('admin.dashboard'));

        $this->assertTrue(
            Hash::check(
                'password_baru123',
                $user->fresh()->password
            )
        );
    }

    public function test_manajer_dapat_mengganti_password(): void
    {
        $user = $this->buatUser('manajer');

        $response = $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'password123',
                'password' => 'password_baru123',
                'password_confirmation' => 'password_baru123',
            ]);

        $response->assertRedirect(route('manajer.dashboard'));

        $this->assertTrue(
            Hash::check(
                'password_baru123',
                $user->fresh()->password
            )
        );
    }

    public function test_ganti_password_menolak_password_lama_salah(): void
    {
        $user = $this->buatUser();

        $response = $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'password_salah',
                'password' => 'password_baru123',
                'password_confirmation' => 'password_baru123',
            ]);

        $response->assertSessionHasErrors('current_password');
    }

    public function test_ganti_password_menolak_password_baru_pendek(): void
    {
        $user = $this->buatUser();

        $response = $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'password123',
                'password' => '123',
                'password_confirmation' => '123',
            ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_ganti_password_menolak_konfirmasi_tidak_cocok(): void
    {
        $user = $this->buatUser();

        $response = $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'password123',
                'password' => 'password_baru123',
                'password_confirmation' => 'password_lain123',
            ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_password_baru_harus_berbeda_dari_password_lama(): void
    {
        $user = $this->buatUser();

        $response = $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'password123',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);

        $response->assertSessionHasErrors('password');
    }

    public function test_kurir_tidak_dapat_mengakses_ganti_password_web(): void
    {
        $user = $this->buatUser('kurir');

        $response = $this->actingAs($user)
            ->get(route('password.edit'));

        $response->assertForbidden();
    }

    public function test_akun_nonaktif_yang_sudah_login_dikeluarkan(): void
    {
        $user = $this->buatUser();

        $this->actingAs($user);

        $user->update([
            'is_active' => false,
        ]);

        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_force_change_password_tidak_memaksa_staf_web(): void
    {
        $user = $this->buatUser('admin');

        $user->update([
            'force_change_password' => true,
        ]);

        $response = $this->actingAs($user)
            ->get(route('admin.dashboard'));

        $response->assertOk();
    }
}
