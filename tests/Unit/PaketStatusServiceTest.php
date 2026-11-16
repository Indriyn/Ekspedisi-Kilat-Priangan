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

    // Diterima boleh berubah menjadi Transit.
    public function test_diterima_boleh_berubah_menjadi_transit(): void
    {
        $this->statusService->validasiTransisi(
            'Diterima',
            'Transit'
        );

        $this->assertTrue(true);
    }

    // Transit boleh berubah menjadi Dikirim.
    public function test_transit_boleh_berubah_menjadi_dikirim(): void
    {
        $this->statusService->validasiTransisi(
            'Transit',
            'Dikirim'
        );

        $this->assertTrue(true);
    }

    // Diterima tidak boleh langsung menjadi Dikirim.
    public function test_diterima_tidak_boleh_langsung_menjadi_dikirim(): void
    {
        $this->expectException(ValidationException::class);

        $this->statusService->validasiTransisi(
            'Diterima',
            'Dikirim'
        );
    }

    // Dikirim tidak boleh kembali menjadi Transit.
    public function test_dikirim_tidak_boleh_kembali_menjadi_transit(): void
    {
        $this->expectException(ValidationException::class);

        $this->statusService->validasiTransisi(
            'Dikirim',
            'Transit'
        );
    }

    // Terkirim merupakan status final.
    public function test_terkirim_tidak_boleh_diubah_lagi(): void
    {
        $this->expectException(ValidationException::class);

        $this->statusService->validasiTransisi(
            'Terkirim',
            'Transit'
        );
    }

    // Retur merupakan status final.
    public function test_retur_tidak_boleh_diubah_lagi(): void
    {
        $this->expectException(ValidationException::class);

        $this->statusService->validasiTransisi(
            'Retur',
            'Dikirim'
        );
    }
}
