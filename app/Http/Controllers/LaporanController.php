<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    /**
     * Menampilkan laporan jumlah pengiriman berdasarkan status.
     */
    public function pengiriman(Request $request)
    {
        $validated = $request->validate([
            'tanggal_mulai' => [
                'nullable',
                'date',
            ],
            'tanggal_akhir' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_mulai',
            ],
        ], [
            'tanggal_mulai.date' => 'Tanggal mulai tidak valid.',
            'tanggal_akhir.date' => 'Tanggal akhir tidak valid.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
        ]);

        // Jika tanggal tidak dipilih, gunakan periode bulan ini.
        $tanggalMulai = $validated['tanggal_mulai']
            ?? now()->startOfMonth()->toDateString();

        $tanggalAkhir = $validated['tanggal_akhir']
            ?? now()->toDateString();

        // Menghitung jumlah paket berdasarkan status saat ini.
        $jumlahPerStatus = Paket::query()
            ->select('status_paket')
            ->selectRaw('COUNT(*) as jumlah')
            ->whereBetween('tanggal_masuk', [
                $tanggalMulai,
                $tanggalAkhir,
            ])
            ->groupBy('status_paket')
            ->pluck('jumlah', 'status_paket');

        // Daftar status agar status dengan jumlah nol tetap ditampilkan.
        $daftarStatus = [
            'Diterima',
            'Transit',
            'Dikirim',
            'Terkirim',
            'Gagal Kirim',
            'Retur',
        ];

        $laporanStatus = collect($daftarStatus)->map(function ($status) use ($jumlahPerStatus) {
            return [
                'status' => $status,
                'jumlah' => (int) ($jumlahPerStatus[$status] ?? 0),
            ];
        });

        $totalPaket = $laporanStatus->sum('jumlah');

        return view('laporan.pengiriman', compact(
            'tanggalMulai',
            'tanggalAkhir',
            'laporanStatus',
            'totalPaket'
        ));
    }

    /**
     * Menampilkan laporan pendapatan berdasarkan zona.
     */
    public function pendapatanZona(Request $request)
    {
        $validated = $request->validate([
            'tanggal_mulai' => [
                'nullable',
                'date',
            ],
            'tanggal_akhir' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_mulai',
            ],
        ], [
            'tanggal_mulai.date' => 'Tanggal mulai tidak valid.',
            'tanggal_akhir.date' => 'Tanggal akhir tidak valid.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
        ]);

        // Jika tanggal tidak dipilih, gunakan periode bulan ini.
        $tanggalMulai = $validated['tanggal_mulai']
            ?? now()->startOfMonth()->toDateString();

        $tanggalAkhir = $validated['tanggal_akhir']
            ?? now()->toDateString();

        // Mengelompokkan seluruh paket berdasarkan zona tujuan.
        // LEFT JOIN digunakan agar paket tanpa zona tetap tercatat.
        $laporanZona = Paket::query()
            ->leftJoin('zona', 'paket.zona_id', '=', 'zona.id')
            ->whereBetween('paket.tanggal_masuk', [
                $tanggalMulai,
                $tanggalAkhir,
            ])
            ->selectRaw("
                COALESCE(zona.nama_zona, 'Zona belum ditentukan') as nama_zona,
                COUNT(paket.id) as jumlah_paket,
                SUM(paket.ongkir) as total_ongkir,
                SUM(paket.biaya_cod) as total_biaya_cod,
                SUM(paket.ongkir + paket.biaya_cod) as total_pendapatan
            ")
            ->groupBy('zona.id', 'zona.nama_zona')
            ->orderBy('zona.id')
            ->get();

        // Total seluruh zona pada periode laporan.
        $totalPaket = $laporanZona->sum('jumlah_paket');
        $totalOngkir = $laporanZona->sum('total_ongkir');
        $totalBiayaCod = $laporanZona->sum('total_biaya_cod');
        $totalPendapatan = $laporanZona->sum('total_pendapatan');

        return view('laporan.pendapatan-zona', compact(
            'tanggalMulai',
            'tanggalAkhir',
            'laporanZona',
            'totalPaket',
            'totalOngkir',
            'totalBiayaCod',
            'totalPendapatan'
        ));
    }
}
