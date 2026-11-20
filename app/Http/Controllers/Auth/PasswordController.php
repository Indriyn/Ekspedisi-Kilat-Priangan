<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PasswordController extends Controller
{
    /**
     * Menampilkan halaman ganti password.
     */
    public function edit(Request $request)
    {
        $user = $request->user();

        // Fitur ganti password web hanya untuk Admin dan Manajer.
        abort_unless(
            in_array($user->role, ['admin', 'manajer'], true),
            403,
            'Akses tidak diizinkan.'
        );

        return view('auth.password');
    }

    /**
     * Memproses perubahan password.
     */
    public function update(Request $request)
    {
        $user = $request->user();

        abort_unless(
            in_array($user->role, ['admin', 'manajer'], true),
            403,
            'Akses tidak diizinkan.'
        );

        $validated = $request->validate([
            'current_password' => [
                'required',
                'current_password:web',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'different:current_password',
            ],
        ], [
            'current_password.required' =>
                'Password lama wajib diisi.',

            'current_password.current_password' =>
                'Password lama yang kamu masukkan salah.',

            'password.required' =>
                'Password baru wajib diisi.',

            'password.min' =>
                'Password baru minimal 8 karakter.',

            'password.confirmed' =>
                'Konfirmasi password baru tidak cocok.',

            'password.different' =>
                'Password baru harus berbeda dari password lama.',
        ]);

        // Model User sudah menggunakan cast password: hashed.
        // Jadi password otomatis di-hash ketika disimpan.
        $user->password = $validated['password'];
        $user->save();

        // Regenerasi session setelah perubahan password.
        $request->session()->regenerate();

        return redirect()
            ->route($user->role . '.dashboard')
            ->with('success', 'Password berhasil diperbarui.');
    }
}
