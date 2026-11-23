<?php

namespace Tests\Feature;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\SetoranCod;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaketHistorisImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Pelanggan $pelanggan;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Import',
            'username' => 'admin_import_test',
            'email' => 'admin_import_test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'force_change_password' => false,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);

        $this->pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'PENGIRIM PENGUJIAN',
            'no_telepon' => '081234567890',
            'alamat' => 'Bandung',
        ]);

        $this->zona = Zona::create([
            'nama_zona' => 'Zona 1',
            'keterangan' => 'Bandung Raya',
        ]);

        $userKurir = User::create([
            'name' => 'Kurir Import',
            'username' => 'KUR-HIST-001',
            'email' => 'kurir_hist@example.com',
            'password' => Hash::make('password123'),
            'role' => 'kurir',
            'force_change_password' => false,
            'is_active' => true,
        ]);

        Kurir::create([
            'user_id' => $userKurir->id,
            'kode_kurir' => 'KUR-HIST-001',
            'no_telepon' => '081234567891',
            'alamat' => 'Bandung',
        ]);
    }

    private function importCsv(
        string $rows,
        array $zoneResponse = ['zona' => 1]
    ) {
        Http::fake([
            '*' => Http::response($zoneResponse, 200),
        ]);

        $csv = implode(',', [
            'no_resi',
            'tanggal_terima',
            'pengirim',
            'penerima',
            'telepon_penerima',
            'kota_tujuan',
            'berat_kg',
            'layanan',
            'status',
            'kode_kurir',
            'nilai_cod',
        ]) . "\n" . $rows;

        return $this->post(
            route('admin.paket.import-historis.process'),
            [
                'file_csv' => UploadedFile::fake()->createWithContent(
                    'paket-historis.csv',
                    $csv
                ),
            ]
        );
    }

    public function test_cod_historis_terkirim_otomatis_dianggap_sudah_disetor(): void
    {
        $response = $this->importCsv(
            "HIST-COD-001,2026-10-01,PENGIRIM PENGUJIAN,Penerima Satu,081234567892,Bandung,2,Reguler,Terkirim,KUR-HIST-001,150000"
        );

        $response->assertRedirect(route('admin.paket.import-historis'));

        $paket = Paket::where(
            'nomor_resi',
            'HIST-COD-001'
        )->firstOrFail();

        $this->assertTrue($paket->is_cod);
        $this->assertSame('Terkirim', $paket->status_paket);

        $this->assertDatabaseHas('setoran_cod', [
            'paket_id' => $paket->id,
            'admin_user_id' => $this->admin->id,
            'jumlah_setoran' => 150000,
        ]);

        $this->assertSame(1, SetoranCod::count());
    }

    public function test_cod_historis_yang_belum_terkirim_tidak_dianggap_sudah_disetor(): void
    {
        $this->importCsv(
            "HIST-COD-002,2026-10-02,PENGIRIM PENGUJIAN,Penerima Dua,081234567893,Bandung,2,Reguler,Transit,KUR-HIST-001,200000"
        );

        $paket = Paket::where(
            'nomor_resi',
            'HIST-COD-002'
        )->firstOrFail();

        $this->assertTrue($paket->is_cod);
        $this->assertSame('Transit', $paket->status_paket);

        $this->assertDatabaseMissing('setoran_cod', [
            'paket_id' => $paket->id,
        ]);
    }

    public function test_paket_historis_non_cod_tidak_memiliki_setoran_cod(): void
    {
        $this->importCsv(
            "HIST-NONCOD-001,2026-10-03,PENGIRIM PENGUJIAN,Penerima Tiga,081234567894,Bandung,1,Reguler,Terkirim,KUR-HIST-001,0"
        );

        $paket = Paket::where(
            'nomor_resi',
            'HIST-NONCOD-001'
        )->firstOrFail();

        $this->assertFalse($paket->is_cod);

        $this->assertDatabaseMissing('setoran_cod', [
            'paket_id' => $paket->id,
        ]);
    }

    public function test_resi_duplikat_dalam_import_dan_database_tidak_digandakan(): void
    {
        $baris = "HIST-DUPLIKAT-001,2026-10-04,PENGIRIM PENGUJIAN,Penerima Empat,081234567895,Bandung,1,Reguler,Terkirim,KUR-HIST-001,100000";

        $this->importCsv($baris);
        $this->importCsv($baris);

        $this->assertSame(
            1,
            Paket::where('nomor_resi', 'HIST-DUPLIKAT-001')->count()
        );

        $this->assertSame(1, SetoranCod::count());
    }

    public function test_import_ulang_file_yang_sama_tidak_menggandakan_paket(): void
    {
        $baris = "HIST-ULANG-001,2026-10-05,PENGIRIM PENGUJIAN,Penerima Lima,081234567896,Bandung,1,Reguler,Terkirim,KUR-HIST-001,125000";

        $this->importCsv($baris);
        $this->importCsv($baris);

        $this->assertSame(
            1,
            Paket::where('nomor_resi', 'HIST-ULANG-001')->count()
        );

        $this->assertSame(1, SetoranCod::count());
    }

    public function test_paket_historis_tanpa_berat_ditandai_perlu_verifikasi(): void
    {
        $this->importCsv(
            "HIST-TANPA-BERAT-001,2026-10-06,PENGIRIM PENGUJIAN,Penerima Enam,081234567897,Bandung,,Reguler,Transit,KUR-HIST-001,0"
        );

        $paket = Paket::where(
            'nomor_resi',
            'HIST-TANPA-BERAT-001'
        )->firstOrFail();

        $this->assertNull($paket->berat_aktual);
        $this->assertNull($paket->berat_tagih);
        $this->assertNull($paket->ongkir);
        $this->assertTrue((bool) $paket->perlu_verifikasi);
    }

    public function test_paket_historis_dengan_zona_tidak_ditemukan_ditandai_manual(): void
    {
        $this->importCsv(
            "HIST-ZONA-MANUAL-001,2026-10-07,PENGIRIM PENGUJIAN,Penerima Tujuh,081234567898,Kota Tidak Dikenal,2,Reguler,Transit,KUR-HIST-001,0",
            ['zona' => null]
        );

        $paket = Paket::where(
            'nomor_resi',
            'HIST-ZONA-MANUAL-001'
        )->firstOrFail();

        $this->assertTrue((bool) $paket->zona_manual);
        $this->assertTrue((bool) $paket->perlu_verifikasi);
        $this->assertNull($paket->zona_id);
        $this->assertNull($paket->ongkir);
    }
}
