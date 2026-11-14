<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    /**
     * Menampilkan data pelanggan untuk Admin.
     */
    public function indexAdmin(Request $request)
    {
        return $this->daftarPelanggan($request, 'admin');
    }

    /**
     * Menampilkan data pelanggan untuk Manajer.
     */
    public function indexManajer(Request $request)
    {
        return $this->daftarPelanggan($request, 'manajer');
    }

    /**
     * Proses pencarian dan daftar pelanggan.
     */
    private function daftarPelanggan(Request $request, $role)
    {
        $keyword = $request->input('search');

        $pelanggan = Pelanggan::query()
            ->when($keyword, function ($query) use ($keyword) {
                $query->where(function ($subQuery) use ($keyword) {
                    $subQuery->where(
                        'nama_pelanggan',
                        'like',
                        "%{$keyword}%"
                    )->orWhere(
                        'no_telepon',
                        'like',
                        "%{$keyword}%"
                    );
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('pelanggan.index', compact(
            'pelanggan',
            'role',
            'keyword'
        ));
    }

    /**
     * Menampilkan form tambah pelanggan.
     */
    public function create()
    {
        return view('pelanggan.create');
    }

    /**
     * Menyimpan pelanggan baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_pelanggan' => [
                'required',
                'string',
                'max:100',
            ],
            'no_telepon' => [
                'required',
                'regex:/^[0-9]+$/',
                'digits_between:10,15',
            ],
            'alamat' => [
                'required',
                'string',
                'max:500',
            ],
        ], [
            'nama_pelanggan.required' => 'Nama pelanggan wajib diisi.',
            'nama_pelanggan.max' => 'Nama pelanggan maksimal 100 karakter.',
            'no_telepon.required' => 'Nomor telepon wajib diisi.',
            'no_telepon.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'no_telepon.digits_between' => 'Nomor telepon harus terdiri dari 10 sampai 15 digit.',
            'alamat.required' => 'Alamat pelanggan wajib diisi.',
            'alamat.max' => 'Alamat maksimal 500 karakter.',
        ]);

        $validated['no_telepon'] = $this->normalisasiTelepon(
            $validated['no_telepon']
        );

        Pelanggan::create($validated);

        return redirect()
            ->route('admin.pelanggan.index')
            ->with('success', 'Data pelanggan berhasil ditambahkan.');
    }

    /**
     * Menampilkan detail pelanggan.
     */
    public function show(Pelanggan $pelanggan)
    {
        return view('pelanggan.show', compact('pelanggan'));
    }

    /**
     * Menampilkan form edit pelanggan.
     */
    public function edit(Pelanggan $pelanggan)
    {
        return view('pelanggan.edit', compact('pelanggan'));
    }

    /**
     * Memperbarui data pelanggan.
     */
    public function update(Request $request, Pelanggan $pelanggan)
    {
        $validated = $request->validate([
            'nama_pelanggan' => [
                'required',
                'string',
                'max:100',
            ],
            'no_telepon' => [
                'required',
                'regex:/^[0-9]+$/',
                'digits_between:10,15',
            ],
            'alamat' => [
                'required',
                'string',
                'max:500',
            ],
        ], [
            'nama_pelanggan.required' => 'Nama pelanggan wajib diisi.',
            'nama_pelanggan.max' => 'Nama pelanggan maksimal 100 karakter.',
            'no_telepon.required' => 'Nomor telepon wajib diisi.',
            'no_telepon.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'no_telepon.digits_between' => 'Nomor telepon harus terdiri dari 10 sampai 15 digit.',
            'alamat.required' => 'Alamat pelanggan wajib diisi.',
            'alamat.max' => 'Alamat maksimal 500 karakter.',
        ]);

        $validated['no_telepon'] = $this->normalisasiTelepon(
            $validated['no_telepon']
        );

        $pelanggan->update($validated);

        return redirect()
            ->route('admin.pelanggan.index')
            ->with('success', 'Data pelanggan berhasil diperbarui.');
    }

    /**
     * Menghapus pelanggan jika belum memiliki paket.
     */
    public function destroy(Pelanggan $pelanggan)
    {
        if ($pelanggan->paket()->exists()) {
            return redirect()
                ->route('admin.pelanggan.index')
                ->with('error', 'Pelanggan tidak dapat dihapus karena sudah memiliki data paket.');
        }

        $pelanggan->delete();

        return redirect()
            ->route('admin.pelanggan.index')
            ->with('success', 'Data pelanggan berhasil dihapus.');
    }

    /**
     * Normalisasi nomor telepon.
     */
    private function normalisasiTelepon($nomor)
    {
        return preg_replace('/[^0-9]/', '', $nomor);
    }
}
