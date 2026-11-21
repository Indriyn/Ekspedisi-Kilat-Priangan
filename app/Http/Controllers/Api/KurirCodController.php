<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Paket;
use Illuminate\Http\Request;

class KurirCodController extends Controller
{
    /**
     * Menampilkan rekap COD milik Kurir yang sedang login.
     */
    public function index(Request $request)
    {
        $kurir = $request->user()->kurir;

        if (!$kurir) {
            return response()->json([
                'success' => false,
                'message' => 'Data kurir tidak ditemukan.',
                'data' => null,
            ], 403);
        }

        $paketCod = Paket::with('setoranCod')
            ->where('is_cod', true)
            ->where('status_paket', 'Terkirim')
            ->whereHas('penugasanTerakhir', function ($query) use ($kurir) {
                $query->where('kurir_id', $kurir->id);
            })
            ->oldest('id')
            ->get();

        $totalCod = $paketCod->sum('nilai_cod');

        $totalDisetor = $paketCod
            ->filter(fn ($paket) => $paket->setoranCod !== null)
            ->sum(fn ($paket) => $paket->setoranCod->jumlah_setoran);

        $totalBelumDisetor = $paketCod
            ->filter(fn ($paket) => $paket->setoranCod === null)
            ->sum('nilai_cod');

        $daftarPaket = $paketCod->map(function ($paket) {
            return [
                'id' => $paket->id,
                'nomor_resi' => $paket->nomor_resi,
                'nama_penerima' => $paket->nama_penerima,
                'nilai_cod' => $paket->nilai_cod,
                'status_setoran' => $paket->setoranCod
                    ? 'Sudah Disetor'
                    : 'Belum Disetor',
                'jumlah_setoran' => $paket->setoranCod
                    ? $paket->setoranCod->jumlah_setoran
                    : 0,
                'tanggal_setoran' => $paket->setoranCod
                    ? $paket->setoranCod->tanggal_setoran?->toDateTimeString()
                    : null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Rekap COD kurir berhasil diambil.',
            'data' => [
                'kurir' => [
                    'id' => $kurir->id,
                    'kode_kurir' => $kurir->kode_kurir,
                    'nama' => $request->user()->name,
                ],
                'ringkasan' => [
                    'jumlah_paket' => $paketCod->count(),
                    'total_cod' => $totalCod,
                    'total_disetor' => $totalDisetor,
                    'total_belum_disetor' => $totalBelumDisetor,
                ],
                'daftar_paket' => $daftarPaket,
            ],
        ]);
    }
}