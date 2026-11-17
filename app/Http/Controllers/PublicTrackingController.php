<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use Illuminate\Http\Request;

class PublicTrackingController extends Controller
{
    /**
     * Menampilkan halaman cek resi publik.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'resi' => [
                'nullable',
                'string',
                'max:30',
            ],
        ], [
            'resi.string' => 'Nomor resi harus berupa teks.',
            'resi.max' => 'Nomor resi terlalu panjang.',
        ]);

        $hasil = null;
        $sudahMencari = $request->filled('resi');

        if ($sudahMencari) {
            $nomorResi = strtoupper(trim($validated['resi']));

            // Hanya mengambil kolom yang diperlukan untuk tracking publik.
            $paket = Paket::query()
                ->select([
                    'id',
                    'nomor_resi',
                    'nama_penerima',
                    'no_telepon_penerima',
                    'kota_tujuan',
                    'status_paket',
                    'tanggal_masuk',
                ])
                ->where('nomor_resi', $nomorResi)
                ->first();

            if ($paket) {
                // Mengambil riwayat tanpa informasi nama atau akun petugas.
                $riwayat = $paket->riwayatStatus()
                    ->select([
                        'status',
                        'catatan',
                        'created_at',
                    ])
                    ->orderBy('created_at', 'asc')
                    ->orderBy('id', 'asc')
                    ->get()
                    ->map(function ($item) {
                        return [
                            'status' => $item->status,
                            'catatan' => $item->catatan,
                            'waktu' => $item->created_at
                                ? $item->created_at->format('d-m-Y H:i')
                                : '-',
                        ];
                    });

                // Data yang dikirim ke halaman hanya data publik.
                $hasil = [
                    'nomor_resi' => $paket->nomor_resi,
                    'nama_penerima' => $paket->nama_penerima,
                    'no_telepon' => $this->samarkanTelepon(
                        $paket->no_telepon_penerima
                    ),
                    'kota_tujuan' => $paket->kota_tujuan,
                    'status_paket' => $paket->status_paket,
                    'tanggal_masuk' => $paket->tanggal_masuk
                        ? $paket->tanggal_masuk->format('d-m-Y')
                        : '-',
                    'riwayat' => $riwayat,
                ];
            }
        }

        return view('tracking.index', [
            'hasil' => $hasil,
            'sudahMencari' => $sudahMencari,
        ]);
    }

    /**
     * Menyamarkan nomor telepon penerima di server.
     * Contoh: 081278912345 menjadi 0812789******.
     */
    private function samarkanTelepon(?string $nomor): string
    {
        if (!$nomor) {
            return '-';
        }

        $panjangNomor = strlen($nomor);

        if ($panjangNomor <= 7) {
            return str_repeat('*', $panjangNomor);
        }

        return substr($nomor, 0, 7)
            . str_repeat('*', $panjangNomor - 7);
    }
}
