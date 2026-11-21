<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KurirApiAuthTest extends TestCase
{
    use RefreshDatabase;

    private function buatKurir(bool $aktif = true, bool $wajibGantiPassword = true): User
    {
        $kode = 'KUR' . strtoupper(substr(uniqid(), -8));

        $user = User::create([
            'name' => 'Kurir Pengujian',
            'username' => $kode,
            'email' => strtolower($kode) . '@kurir.test',
            'password' => Hash::make('password123'),
            'role' => 'kurir',
            'force_change_password' => $wajibGantiPassword,
            'is_active' => $aktif,
        ]);

        Kurir::create([
            'user_id' => $user->id,
            'kode_kurir' => $kode,
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);

        return $user;
    }

    private function loginKurir(User $user, string $password = 'password123'): string
    {
        $kurir = $user->kurir;

        $response = $this->postJson('/api/kurir/login', [
            'kode_kurir' => $kurir->kode_kurir,
            'password' => $password,
        ]);

        $response->assertOk();

        return $response->json('data.access_token');
    }

    public function test_kurir_dapat_login_dan_menerima_token(): void
    {
        $user = $this->buatKurir();

        $response = $this->postJson('/api/kurir/login', [
            'kode_kurir' => $user->kurir->kode_kurir,
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.force_change_password', true)
            ->assertJsonPath('data.kurir.kode_kurir', $user->kurir->kode_kurir);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'kurir-app',
        ]);
    }

    public function test_login_kurir_ditolak_jika_password_salah(): void
    {
        $user = $this->buatKurir();

        $this->postJson('/api/kurir/login', [
            'kode_kurir' => $user->kurir->kode_kurir,
            'password' => 'password_salah',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_login_kurir_ditolak_jika_akun_nonaktif(): void
    {
        $user = $this->buatKurir(aktif: false);

        $this->postJson('/api/kurir/login', [
            'kode_kurir' => $user->kurir->kode_kurir,
            'password' => 'password123',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_kurir_dapat_mengganti_password_pertama(): void
    {
        $user = $this->buatKurir();
        $token = $this->loginKurir($user);

        $this->withToken($token)
            ->putJson('/api/kurir/password/pertama', [
                'password' => 'passwordBaru123',
                'password_confirmation' => 'passwordBaru123',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.force_change_password', false);

        $user->refresh();

        $this->assertFalse($user->force_change_password);
        $this->assertTrue(Hash::check('passwordBaru123', $user->password));
    }

    public function test_ganti_password_pertama_menolak_konfirmasi_tidak_cocok(): void
    {
        $user = $this->buatKurir();
        $token = $this->loginKurir($user);

        $this->withToken($token)
            ->putJson('/api/kurir/password/pertama', [
                'password' => 'passwordBaru123',
                'password_confirmation' => 'passwordLain123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_kurir_dapat_mengganti_password_biasa(): void
    {
        $user = $this->buatKurir(wajibGantiPassword: false);
        $token = $this->loginKurir($user);

        $this->withToken($token)
            ->putJson('/api/kurir/password', [
                'password_lama' => 'password123',
                'password' => 'passwordBaru123',
                'password_confirmation' => 'passwordBaru123',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(
            Hash::check('passwordBaru123', $user->fresh()->password)
        );
    }

    public function test_ganti_password_menolak_password_lama_yang_salah(): void
    {
        $user = $this->buatKurir(wajibGantiPassword: false);
        $token = $this->loginKurir($user);

        $this->withToken($token)
            ->putJson('/api/kurir/password', [
                'password_lama' => 'password_salah',
                'password' => 'passwordBaru123',
                'password_confirmation' => 'passwordBaru123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password_lama');
    }

    public function test_kurir_dapat_logout_dan_token_dihapus(): void
    {
        $user = $this->buatKurir(wajibGantiPassword: false);
        $token = $this->loginKurir($user);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'kurir-app',
        ]);

        $this->withToken($token)
            ->postJson('/api/kurir/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'kurir-app',
        ]);
    }

    public function test_endpoint_password_membutuhkan_token(): void
    {
        $this->putJson('/api/kurir/password', [
            'password_lama' => 'password123',
            'password' => 'passwordBaru123',
            'password_confirmation' => 'passwordBaru123',
        ])->assertUnauthorized();
    }
}