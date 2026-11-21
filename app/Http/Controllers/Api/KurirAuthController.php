<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kurir;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class KurirAuthController extends Controller
{
    /**
     * Login kurir menggunakan kode kurir dan password.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'kode_kurir' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $kurir = Kurir::with('user')
            ->where('kode_kurir', $validated['kode_kurir'])
            ->first();

        $user = $kurir?->user;

        if (
            !$user ||
            $user->role !== 'kurir' ||
            !$user->is_active ||
            !Hash::check($validated['password'], $user->password)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Kode kurir atau password salah, atau akun tidak aktif.',
                'data' => null,
            ], 401);
        }

        $token = $user->createToken('kurir-app');

        return response()->json([
            'success' => true,
            'message' => $user->force_change_password
                ? 'Login berhasil. Silakan ganti password terlebih dahulu.'
                : 'Login berhasil.',
            'data' => [
                'access_token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'force_change_password' => $user->force_change_password,
                'kurir' => [
                    'id' => $kurir->id,
                    'kode_kurir' => $kurir->kode_kurir,
                    'nama' => $user->name,
                ],
            ],
        ]);
    }

    /**
     * Mengganti password pertama kali.
     */
    public function gantiPasswordPertama(Request $request)
    {
        $user = $request->user();

        if (!$user->force_change_password) {
            return response()->json([
                'success' => false,
                'message' => 'Password pertama sudah pernah diganti.',
                'data' => null,
            ], 409);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->password = $validated['password'];
        $user->force_change_password = false;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password pertama berhasil diganti.',
            'data' => [
                'force_change_password' => false,
            ],
        ]);
    }

    /**
     * Mengganti password biasa.
     */
    public function gantiPassword(Request $request)
    {
        $user = $request->user();

        if ($user->force_change_password) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan ganti password pertama terlebih dahulu.',
                'data' => null,
            ], 403);
        }

        $validated = $request->validate([
            'password_lama' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (!Hash::check($validated['password_lama'], $user->password)) {
            throw ValidationException::withMessages([
                'password_lama' => 'Password lama tidak sesuai.',
            ]);
        }

        $user->password = $validated['password'];
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diperbarui.',
            'data' => null,
        ]);
    }

    /**
     * Logout dan mencabut token yang sedang digunakan.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
            'data' => null,
        ]);
    }
}