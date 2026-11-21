<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Paket;
use Illuminate\Http\Request;

class KurirPaketController extends Controller
{
    /**
     * Menampilkan daftar paket aktif milik kurir yang login.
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

        $paket = Paket::query()
            ->where('status_paket', 'Dikirim')
            ->whereHas('penugasan', function ($query) use ($kurir) {
                $query->where('kurir_id', $kurir->id)
                    ->whereNull('tanggal_selesai');
            })
            ->with([
                'penugasan' => function ($query) use ($kurir) {
                    $query->where('kurir_id', $kurir->id)
                        ->whereNull('tanggal_selesai');
                },
            ])
            ->latest('id')
            ->paginate(10);

        $paket->through(function ($item) {
            return [
                'id' => $item->id,
                'nomor_resi' => $item->nomor_resi,
                'nama_penerima' => $item->nama_penerima,
                'no_telepon_penerima' => $item->no_telepon_penerima,
                'kota_tujuan' => $item->kota_tujuan,
                'alamat_tujuan' => $item->alamat_tujuan,
                'status_paket' => $item->status_paket,
                'is_cod' => $item->is_cod,
                'nilai_cod' => $item->is_cod ? $item->nilai_cod : 0,
                'tanggal_masuk' => $item->tanggal_masuk?->format('Y-m-d'),
                'tanggal_penugasan' => $item->penugasan->first()
                    ?->tanggal_penugasan?->toDateTimeString(),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Daftar paket aktif berhasil diambil.',
            'data' => $paket,
        ]);
    }

    /**
     * Menampilkan detail paket yang masih ditugaskan
     * kepada kurir yang sedang login.
     */
    public function show(Request $request, int $id)
    {
        $kurir = $request->user()->kurir;

        if (!$kurir) {
            return response()->json([
                'success' => false,
                'message' => 'Data kurir tidak ditemukan.',
                'data' => null,
            ], 403);
        }

        $paket = Paket::query()
            ->whereKey($id)
            ->where('status_paket', 'Dikirim')
            ->whereHas('penugasan', function ($query) use ($kurir) {
                $query->where('kurir_id', $kurir->id)
                    ->whereNull('tanggal_selesai');
            })
            ->with([
                'riwayatStatus' => function ($query) {
                    $query->orderBy('created_at', 'asc');
                },
                'penugasan' => function ($query) use ($kurir) {
                    $query->where('kurir_id', $kurir->id)
                        ->whereNull('tanggal_selesai');
                },
            ])
            ->first();

        if (!$paket) {
            return response()->json([
                'success' => false,
                'message' => 'Paket tidak ditemukan atau bukan tugas aktif milik Anda.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail paket berhasil diambil.',
            'data' => [
                'id' => $paket->id,
                'nomor_resi' => $paket->nomor_resi,
                'nama_penerima' => $paket->nama_penerima,
                'no_telepon_penerima' => $paket->no_telepon_penerima,
                'kota_tujuan' => $paket->kota_tujuan,
                'alamat_tujuan' => $paket->alamat_tujuan,
                'berat_aktual' => $paket->berat_aktual,
                'berat_tagih' => $paket->berat_tagih,
                'jenis_layanan' => $paket->jenis_layanan,
                'ongkir' => $paket->ongkir,
                'is_cod' => $paket->is_cod,
                'nilai_cod' => $paket->is_cod ? $paket->nilai_cod : 0,
                'biaya_cod' => $paket->biaya_cod,
                'jumlah_gagal' => $paket->jumlah_gagal,
                'status_paket' => $paket->status_paket,
                'tanggal_masuk' => $paket->tanggal_masuk?->format('Y-m-d'),
                'tanggal_penugasan' => $paket->penugasan->first()
                    ?->tanggal_penugasan?->toDateTimeString(),
                'riwayat_status' => $paket->riwayatStatus->map(function ($riwayat) {
                    return [
                        'status' => $riwayat->status,
                        'catatan' => $riwayat->catatan,
                        'waktu' => $riwayat->created_at?->toDateTimeString(),
                    ];
                })->values(),
            ],
        ]);
    }
}
