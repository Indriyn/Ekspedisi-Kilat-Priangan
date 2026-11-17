<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use App\Models\SetoranCod;
use App\Models\Kurir;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CodController extends Controller
{
    /**
     * Menampilkan daftar paket COD yang sudah terkirim.
     * Hanya dapat diakses oleh Admin melalui route.
     */
    public function index(Request $request)
    {
        $query = Paket::with([
            'setoranCod',
            'penugasanTerakhir.kurir',
        ])
            ->where('is_cod', true)
            ->where('status_paket', 'Terkirim');

        // Pencarian berdasarkan nomor resi atau nama penerima.
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('nomor_resi', 'like', "%{$search}%")
                    ->orWhere('nama_penerima', 'like', "%{$search}%");
            });
        }

        // Paket paling lama ditampilkan terlebih dahulu.
        $paket = $query->oldest('id')
            ->paginate(10)
            ->withQueryString();

        return view('cod.index', compact('paket'));
    }

    /**
     * Mencatat setoran COD untuk satu paket.
     */
    public function setor(Paket $paket)
    {
        DB::transaction(function () use ($paket) {
            // Mengunci paket agar tidak diproses bersamaan.
            $paketTerkunci = Paket::whereKey($paket->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Paket harus menggunakan pembayaran COD.
            if (!$paketTerkunci->is_cod) {
                throw ValidationException::withMessages([
                    'cod' => 'Paket ini tidak menggunakan pembayaran COD.',
                ]);
            }

            // Paket harus sudah terkirim.
            if ($paketTerkunci->status_paket !== 'Terkirim') {
                throw ValidationException::withMessages([
                    'cod' => 'Setoran hanya dapat dilakukan untuk paket yang sudah terkirim.',
                ]);
            }

            // Mencegah setoran lebih dari satu kali.
            $sudahDisetor = SetoranCod::where(
                'paket_id',
                $paketTerkunci->id
            )->exists();

            if ($sudahDisetor) {
                throw ValidationException::withMessages([
                    'cod' => 'Setoran COD untuk paket ini sudah tercatat.',
                ]);
            }

            // Nominal selalu diambil dari database, bukan dari input pengguna.
            if ((int) $paketTerkunci->nilai_cod < 1) {
                throw ValidationException::withMessages([
                    'cod' => 'Nilai COD paket tidak valid.',
                ]);
            }

            // Mencatat setoran penuh oleh Admin yang sedang login.
            SetoranCod::create([
                'paket_id' => $paketTerkunci->id,
                'admin_user_id' => Auth::id(),
                'jumlah_setoran' => $paketTerkunci->nilai_cod,
                'tanggal_setoran' => now(),
            ]);
        });

        return redirect()
            ->route('admin.cod.index')
            ->with('success', 'Setoran COD berhasil dicatat.');
    }

    /**
     * Menampilkan rekap COD berdasarkan kurir.
     * Hanya dapat diakses oleh Manager melalui route.
     */
    public function rekap()
    {
        // Mengambil seluruh paket COD yang sudah terkirim.
        $paketCod = Paket::with([
            'setoranCod',
            'penugasanTerakhir.kurir.user',
        ])
            ->where('is_cod', true)
            ->where('status_paket', 'Terkirim')
            ->get();

        // Mengelompokkan paket berdasarkan kurir terakhir.
        $rekap = $paketCod
            ->filter(function ($paket) {
                return $paket->penugasanTerakhir?->kurir !== null;
            })
            ->groupBy(function ($paket) {
                return $paket->penugasanTerakhir->kurir_id;
            })
            ->map(function ($daftarPaket) {
                $kurir = $daftarPaket->first()
                    ->penugasanTerakhir
                    ->kurir;

                $totalCod = $daftarPaket->sum('nilai_cod');

                $totalDisetor = $daftarPaket
                    ->filter(fn ($paket) => $paket->setoranCod !== null)
                    ->sum(function ($paket) {
                        return $paket->setoranCod->jumlah_setoran;
                    });

                $totalBelumDisetor = $daftarPaket
                    ->filter(fn ($paket) => $paket->setoranCod === null)
                    ->sum('nilai_cod');

                return [
                    'kurir' => $kurir,
                    'jumlah_paket' => $daftarPaket->count(),
                    'total_cod' => $totalCod,
                    'total_disetor' => $totalDisetor,
                    'total_belum_disetor' => $totalBelumDisetor,
                ];
            })
            ->sortBy(function ($item) {
                return $item['kurir']->kode_kurir;
            })
            ->values();

        // Total keseluruhan seluruh kurir.
        $totalKeseluruhan = [
            'jumlah_paket' => $rekap->sum('jumlah_paket'),
            'total_cod' => $rekap->sum('total_cod'),
            'total_disetor' => $rekap->sum('total_disetor'),
            'total_belum_disetor' => $rekap->sum('total_belum_disetor'),
        ];

        return view('cod.rekap', compact(
            'rekap',
            'totalKeseluruhan'
        ));
    }
}
