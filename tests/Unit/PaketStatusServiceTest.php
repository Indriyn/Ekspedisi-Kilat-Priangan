<?php

namespace Tests\Unit;

use App\Services\PaketStatusService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaketStatusServiceTest extends TestCase
{
    private PaketStatusService $statusService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->statusService = new PaketStatusService();
    }

    public function test_diterima_boleh_berubah_menjadi_transit(): void
    {
        $this->statusService->validasiTransisi(
            'Diterima',
            'Transit'
        );

        $this->assertTrue(true);
    }

    public function test_diterima_tidak_boleh_langsung_menjadi_dikirim(): void
    {
        $this->expectException(ValidationException::class);

        $this->statusService->validasiTransisi(
            'Diterima',
            'Dikirim'
        );
    }

    public function test_transit_tidak_boleh_diubah_menjadi_dikirim_secara_manual(): void
    {
        $this->expectException(ValidationException::class);

        $this->statusService->validasiTransisi(
            'Transit',
            'Dikirim'
        );
    }

    public function test_dikirim_tidak_boleh_kembali_menjadi_transit(): void
    {
        $this->expectException(ValidationException::class);

        $this->statusService->validasiTransisi(
            'Dikirim',
            'Transit'
        );
    }

    public function test_gagal_kirim_pertama_tidak_boleh_langsung_retur(): void
    {
        $this->expectException(ValidationException::class);

        $this->statusService->validasiTransisi(
            'Gagal Kirim',
            'Retur',
            1
        );
    }

    public function test_gagal_kirim_kedua_boleh_diubah_menjadi_retur(): void
    {
        $this->statusService->validasiTransisi(
            'Gagal Kirim',
            'Retur',
            2
        );

        $this->assertTrue(true);
    }

    public function test_terkirim_merupakan_status_final(): void
    {
        $this->expectException(ValidationException::class);

        $this->statusService->validasiTransisi(
            'Terkirim',
            'Transit'
        );
    }

    public function test_retur_merupakan_status_final(): void
    {
        $this->expectException(ValidationException::class);

        $this->statusService->validasiTransisi(
            'Retur',
            'Dikirim'
        );
    }
}
