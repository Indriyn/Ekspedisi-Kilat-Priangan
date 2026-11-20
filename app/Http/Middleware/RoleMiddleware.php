<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {

        $user = $request->user();

        // Memastikan pengguna sudah login.
        if (!$user) {
            return redirect()->route('login');
        }

        // Akun nonaktif tidak boleh menggunakan sesi lama.
        if (!$user->is_active) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'username' => 'Akun kamu sedang tidak aktif.',
                ]);
        }

        // Memastikan role sesuai dengan halaman.
        if (!in_array($user->role, $roles, true)) {
            abort(
                403,
                'Kamu tidak memiliki hak akses ke halaman ini.'
            );
        }

        return $next($request);
    }
}
