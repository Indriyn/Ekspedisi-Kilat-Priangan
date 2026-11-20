<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    // Menampilkan halaman login.
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectByRole();
        }

        return view('auth.login');
    }

    // Memproses login
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (!Auth::attempt($credentials)) {
            return back()
                ->withErrors([
                    'username' => 'Username atau password salah.',
                ])
                ->onlyInput('username');
        }

        // Regenerasi session setelah login berhasil.
        $request->session()->regenerate();

        $user = Auth::user();

        // Kurir tidak diperbolehkan login melalui web.
        if ($user->role === 'kurir') {
            return $this->logoutAndRedirect(
                $request,
                'Akun kurir harus menggunakan aplikasi Android.'
            );
        }

        // Akun nonaktif tidak boleh masuk.
        if (!$user->is_active) {
            return $this->logoutAndRedirect(
                $request,
                'Akun kamu sedang tidak aktif.'
            );
        }

        // Hanya Admin dan Manajer yang boleh login web.
        if (!in_array($user->role, ['admin', 'manajer'], true)) {
            return $this->logoutAndRedirect(
                $request,
                'Role akun tidak memiliki akses ke sistem web.'
            );
        }

        return $this->redirectByRole();
    }

    /**
     * Memproses logout.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Kamu berhasil logout.');
    }

    /**
     * Mengarahkan pengguna sesuai role.
     */
    private function redirectByRole()
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->is_active) {
            Auth::logout();

            return redirect()
                ->route('login')
                ->withErrors([
                    'username' => 'Akun kamu sedang tidak aktif.',
                ]);
        }

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($user->role === 'manajer') {
            return redirect()->route('manajer.dashboard');
        }

        Auth::logout();

        return redirect()->route('login');
    }

    /**
     * Logout dan mengembalikan pengguna ke halaman login.
     */
    private function logoutAndRedirect(
        Request $request,
        string $message
    ) {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->withErrors([
                'username' => $message,
            ])
            ->onlyInput('username');
    }
}
