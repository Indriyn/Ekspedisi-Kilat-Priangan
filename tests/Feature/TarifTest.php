<?php

namespace Tests\Feature;

use App\Models\Tarif;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TarifTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $manajer;
    protected Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Pengujian',
            'username' => 'admin_tarif_test',
            'email' => 'admin_tarif_test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'force_change_password' => false,
            'is_active' => true,
        ]);

        $this->manajer = User::create([
            'name' => 'Manajer Pengujian',
            'username' => 'manajer_tarif_test',
            'email' => 'manajer_tarif_test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'manajer',
            'force_change_password' => false,
            'is_active' => true,
        ]);

        $this->zona = Zona::create([
            'nama_zona' => 'Zona 1',
            'keterangan' => 'Bandung Raya',
        ]);

        Tarif::create([
            'zona_id' => $this->zona->id,
            'harga_per_kg' => 8000,
            'berlaku_mulai' => now()->subDay()->toDateString(),
            'berlaku_sampai' => null,
            'created_by' => $this->manajer->id,
        ]);
    }

    public function test_admin_dapat_melihat_tarif(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.tarif.index'));

        $response->assertOk();
        $response->assertSee('Zona 1');
        $response->assertSee('8.000');
    }

    public function test_manajer_dapat_melihat_tarif(): void
    {
        $response = $this->actingAs($this->manajer)
            ->get(route('manajer.tarif.index'));

        $response->assertOk();
        $response->assertSee('Zona 1');
        $response->assertSee('8.000');
    }

    public function test_manajer_dapat_membuka_form_tambah_tarif(): void
    {
        $response = $this->actingAs($this->manajer)
            ->get(route('manajer.tarif.create'));

        $response->assertOk();
        $response->assertSee('Perbarui Tarif Pengiriman');
    }
    
    public function test_manajer_dapat_menambahkan_tarif_baru(): void
    {
        $tanggalMulai = now()->addDay()->toDateString();

        $response = $this->actingAs($this->manajer)
            ->post(route('manajer.tarif.store'), [
                'zona_id' => $this->zona->id,
                'harga_per_kg' => 10000,
                'berlaku_mulai' => $tanggalMulai,
            ]);

        $response->assertRedirect(route('manajer.tarif.index'));
        $response->assertSessionHas('success');

        $tarifBaru = Tarif::where('zona_id', $this->zona->id)
            ->where('harga_per_kg', 10000)
            ->whereDate('berlaku_mulai', $tanggalMulai)
            ->first();

        $this->assertNotNull($tarifBaru);
        $this->assertNull($tarifBaru->berlaku_sampai);
        $this->assertSame($this->manajer->id, $tarifBaru->created_by);

        $tarifLama = Tarif::where('zona_id', $this->zona->id)
            ->where('harga_per_kg', 8000)
            ->first();

        $this->assertSame(
            now()->toDateString(),
            $tarifLama->fresh()->berlaku_sampai->toDateString()
        );
    }

    public function test_admin_tidak_dapat_menambahkan_tarif(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('manajer.tarif.store'), [
                'zona_id' => $this->zona->id,
                'harga_per_kg' => 10000,
                'berlaku_mulai' => now()->addDay()->toDateString(),
            ]);

        $response->assertForbidden();

        $this->assertDatabaseCount('tarif', 1);
    }

    public function test_tarif_menolak_harga_nol(): void
    {
        $response = $this->actingAs($this->manajer)
            ->post(route('manajer.tarif.store'), [
                'zona_id' => $this->zona->id,
                'harga_per_kg' => 0,
                'berlaku_mulai' => now()->addDay()->toDateString(),
            ]);

        $response->assertSessionHasErrors('harga_per_kg');

        $this->assertDatabaseCount('tarif', 1);
    }

    public function test_tarif_menolak_tanggal_berlaku_yang_sama(): void
    {
        $response = $this->actingAs($this->manajer)
            ->post(route('manajer.tarif.store'), [
                'zona_id' => $this->zona->id,
                'harga_per_kg' => 10000,
                'berlaku_mulai' => now()->subDay()->toDateString(),
            ]);

        $response->assertSessionHasErrors('berlaku_mulai');

        $this->assertDatabaseCount('tarif', 1);
    }

    public function test_tarif_menolak_zona_yang_tidak_ada(): void
    {
        $response = $this->actingAs($this->manajer)
            ->post(route('manajer.tarif.store'), [
                'zona_id' => 99999,
                'harga_per_kg' => 10000,
                'berlaku_mulai' => now()->addDay()->toDateString(),
            ]);

        $response->assertSessionHasErrors('zona_id');

        $this->assertDatabaseCount('tarif', 1);
    }
}