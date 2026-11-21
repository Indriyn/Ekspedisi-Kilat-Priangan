<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Paket;
use App\Services\PaketStatusService;
use Illuminate\Http\Request;

class KurirStatusController extends Controller
{
    /**
     * Melaporkan paket berhasil diterima.
     */
    public function terkirim(
        Request $request,
        int $id,
        PaketStatusService $statusService
    ) {
        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $paket = Paket::findOrFail($id);

        $statusService->terkirim(
            $paket,
            $request->user()->id,
            $validated['catatan'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Paket berhasil ditandai sebagai Terkirim.',
            'data' => [
                'paket_id' => $paket->id,
                'nomor_resi' => $paket->nomor_resi,
                'status_paket' => 'Terkirim',
            ],
        ]);
    }

    /**
     * Melaporkan pengiriman gagal.
     */
    public function gagalKirim(
        Request $request,
        int $id,
        PaketStatusService $statusService
    ) {
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:500'],
        ]);

        $paket = Paket::findOrFail($id);

        $statusService->gagalKirim(
            $paket,
            $validated['catatan'],
            $request->user()->id
        );

        $paket->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Gagal kirim berhasil dicatat.',
            'data' => [
                'paket_id' => $paket->id,
                'nomor_resi' => $paket->nomor_resi,
                'status_paket' => $paket->status_paket,
                'jumlah_gagal' => $paket->jumlah_gagal,
            ],
        ]);
    }
}
