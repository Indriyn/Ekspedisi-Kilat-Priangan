<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {

        // Mengambil pengguna yang sedang login.
        $user = $request->user();

        // Memeriksa apakah role pengguna diizinkan.
        if (!$user || !in_array($user->role, $roles, true)) {
            abort(403, 'Kamu tidak memiliki hak akses ke halaman ini.');
        }

        // Jika role sesuai, lanjutkan ke halaman tujuan.
        return $next($request);
    }
}
