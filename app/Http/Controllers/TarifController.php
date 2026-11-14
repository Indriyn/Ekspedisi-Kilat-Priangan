<?php

namespace App\Http\Controllers;

use App\Models\Tarif;
use App\Models\Zona;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TarifController extends Controller
{
    // Daftar tarif untuk Admin.
    public function indexAdmin()
    {
        return $this->daftarTarif();
    }

    // Daftar tarif untuk Manajer.
    public function indexManajer()
    {
        return $this->daftarTarif();
    }

    // Menampilkan daftar zona dan seluruh riwayat tarif.
    private function daftarTarif()
    {
        $zona = Zona::with([
            'tarif' => function ($query) {
                $query->with('zona')->oldest('berlaku_mulai');
            }
        ])->oldest('id')->get();

        return view('tarif.index', compact('zona'));
    }

    // Menampilkan form penambahan tarif.
    public function create()
    {
        $zona = Zona::oldest('id')->get();

        return view('tarif.create', compact('zona'));
    }

    // Menyimpan tarif baru tanpa menghapus tarif sebelumnya.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'zona_id' => ['required', 'exists:zona,id'],
            'harga_per_kg' => ['required', 'integer', 'min:1'],
            'berlaku_mulai' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'zona_id.required' => 'Zona wajib dipilih.',
            'zona_id.exists' => 'Zona yang dipilih tidak ditemukan.',
            'harga_per_kg.required' => 'Tarif wajib diisi.',
            'harga_per_kg.integer' => 'Tarif harus berupa angka bulat.',
            'harga_per_kg.min' => 'Tarif harus lebih dari nol.',
            'berlaku_mulai.required' => 'Tanggal mulai berlaku wajib diisi.',
            'berlaku_mulai.after_or_equal' => 'Tanggal mulai berlaku tidak boleh sebelum hari ini.',
        ]);

        DB::transaction(function () use ($validated) {
            $tanggalMulai = $validated['berlaku_mulai'];

            $tarifZona = Tarif::where('zona_id', $validated['zona_id'])
                ->orderByDesc('berlaku_mulai')
                ->lockForUpdate()
                ->get();

            // Cegah tanggal berlaku yang sama atau lebih awal
            // daripada riwayat tarif yang sudah tersimpan.
            $tarifMendatang = $tarifZona->first(function ($tarif) use ($tanggalMulai) {
                return $tarif->berlaku_mulai->toDateString() >= $tanggalMulai;
            });

            if ($tarifMendatang) {
                throw ValidationException::withMessages([
                    'berlaku_mulai' => 'Tanggal mulai harus lebih baru daripada tanggal tarif yang sudah terdaftar.',
                ]);
            }

            // Tutup masa berlaku tarif sebelumnya sehari sebelum tarif baru.
            $tarifAktif = $tarifZona->first(function ($tarif) use ($tanggalMulai) {
                return $tarif->berlaku_sampai === null
                    || $tarif->berlaku_sampai->toDateString() >= $tanggalMulai;
            });

            if ($tarifAktif) {
                $tarifAktif->update([
                    'berlaku_sampai' => date(
                        'Y-m-d',
                        strtotime($tanggalMulai . ' -1 day')
                    ),
                ]);
            }

            Tarif::create([
                'zona_id' => $validated['zona_id'],
                'harga_per_kg' => $validated['harga_per_kg'],
                'berlaku_mulai' => $tanggalMulai,
                'berlaku_sampai' => null,
                'created_by' => auth()->id(),
            ]);
        });

        return redirect()
            ->route('manajer.tarif.index')
            ->with('success', 'Tarif baru berhasil disimpan.');
    }
}