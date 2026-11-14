<?php

namespace App\Http\Controllers;

use App\Models\Kurir;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class KurirController extends Controller
{
    // Daftar kurir untuk Admin.
    public function indexAdmin(Request $request)
    {
        return $this->daftarKurir($request);
    }

    // Daftar kurir untuk Manajer.
    public function indexManajer(Request $request)
    {
        return $this->daftarKurir($request);
    }

    // Menampilkan daftar kurir.
    private function daftarKurir(Request $request)
    {
        $keyword = $request->search;

        $kurir = Kurir::with('user')
            ->when($keyword, function ($query) use ($keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('kode_kurir', 'like', "%{$keyword}%")
                        ->orWhere('no_telepon', 'like', "%{$keyword}%")
                        ->orWhereHas('user', function ($userQuery) use ($keyword) {
                            $userQuery->where('name', 'like', "%{$keyword}%");
                        });
                });
            })
            ->oldest()
            ->paginate(10)
            ->withQueryString();

        return view('kurir.index', [
            'kurir' => $kurir,
            'keyword' => $keyword,
        ]);
    }

    // Menampilkan form tambah kurir.
    public function create()
    {
        return view('kurir.create');
    }

    // Menyimpan kurir baru.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kode_kurir' => ['required', 'string', 'max:30', 'unique:kurir,kode_kurir'],
            'no_telepon' => ['required', 'regex:/^[0-9]+$/', 'digits_between:10,15'],
            'alamat' => ['required', 'string', 'max:500'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'nama.required' => 'Nama kurir wajib diisi.',
            'kode_kurir.required' => 'Kode kurir wajib diisi.',
            'kode_kurir.unique' => 'Kode kurir sudah digunakan.',
            'no_telepon.required' => 'Nomor telepon wajib diisi.',
            'no_telepon.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'no_telepon.digits_between' => 'Nomor telepon harus terdiri dari 10 sampai 15 angka.',
            'alamat.required' => 'Alamat wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['nama'],
                'email' => strtolower($validated['kode_kurir']) . '@kurir.test',
                'username' => $validated['kode_kurir'],
                'password' => Hash::make($validated['password']),
                'role' => 'kurir',
                'force_change_password' => true,
                'is_active' => true,
            ]);

            Kurir::create([
                'user_id' => $user->id,
                'kode_kurir' => $validated['kode_kurir'],
                'no_telepon' => $validated['no_telepon'],
                'alamat' => $validated['alamat'],
            ]);
        });

        return redirect()
            ->route('admin.kurir.index')
            ->with('success', 'Data kurir berhasil ditambahkan.');
    }

    // Menampilkan form edit kurir.
    public function edit(Kurir $kurir)
    {
        $kurir->load('user');

        return view('kurir.edit', compact('kurir'));
    }

    // Memperbarui data kurir.
    public function update(Request $request, Kurir $kurir)
    {
        $kurir->load('user');

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kode_kurir' => [
                'required',
                'string',
                'max:30',
                Rule::unique('kurir', 'kode_kurir')->ignore($kurir->id),
                Rule::unique('users', 'username')->ignore($kurir->user_id),
            ],
            'no_telepon' => ['required', 'regex:/^[0-9]+$/', 'digits_between:10,15'],
            'alamat' => ['required', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama kurir wajib diisi.',
            'kode_kurir.required' => 'Kode kurir wajib diisi.',
            'kode_kurir.unique' => 'Kode kurir atau username sudah digunakan.',
            'no_telepon.required' => 'Nomor telepon wajib diisi.',
            'no_telepon.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'no_telepon.digits_between' => 'Nomor telepon harus terdiri dari 10 sampai 15 angka.',
            'alamat.required' => 'Alamat wajib diisi.',
        ]);

        DB::transaction(function () use ($validated, $kurir) {
            $kurir->update([
                'kode_kurir' => $validated['kode_kurir'],
                'no_telepon' => $validated['no_telepon'],
                'alamat' => $validated['alamat'],
            ]);

            $kurir->user->update([
                'name' => $validated['nama'],
                'username' => $validated['kode_kurir'],
            ]);
        });

        return redirect()
            ->route('admin.kurir.index')
            ->with('success', 'Data kurir berhasil diperbarui.');
    }

    // Mengaktifkan atau menonaktifkan akun kurir.
    public function toggleStatus(Kurir $kurir)
    {
        $kurir->load('user');

        // Jika kurir sedang aktif, periksa apakah masih membawa paket.
        if ($kurir->user->is_active) {
            $masihMembawaPaket = Penugasan::where('kurir_id', $kurir->id)
                ->whereNull('tanggal_selesai')
                ->whereHas('paket', function ($query) {
                    $query->where('status_paket', 'Dikirim');
                })
                ->exists();

            if ($masihMembawaPaket) {
                return back()->with(
                    'error',
                    'Kurir tidak dapat dinonaktifkan karena masih memiliki paket berstatus Dikirim.'
                );
            }
        }

        $kurir->user->update([
            'is_active' => !$kurir->user->is_active,
        ]);

        $pesan = $kurir->user->is_active
            ? 'Akun kurir berhasil diaktifkan.'
            : 'Akun kurir berhasil dinonaktifkan.';

        return back()->with('success', $pesan);
    }

    // Reset password kurir oleh Admin.
    public function resetPassword(Request $request, Kurir $kurir)
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $kurir->load('user');

        $kurir->user->update([
            'password' => Hash::make($validated['password']),
            'force_change_password' => true,
        ]);

        return back()->with(
            'success',
            'Password berhasil direset. Kurir wajib mengganti password saat login berikutnya.'
        );
    }
}