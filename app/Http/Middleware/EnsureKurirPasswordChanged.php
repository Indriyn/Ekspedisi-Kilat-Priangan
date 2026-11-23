<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKurirPasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->role !== 'kurir') {
            return response()->json([
                'success' => false,
                'message' => 'Akses hanya diperbolehkan untuk akun kurir.',
                'data' => null,
            ], 403);
        }

        if (!$user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun kurir tidak aktif.',
                'data' => null,
            ], 403);
        }

        if ($user->force_change_password) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan ganti password pertama terlebih dahulu.',
                'data' => null,
            ], 403);
        }

        return $next($request);
    }
}