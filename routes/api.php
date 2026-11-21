<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\KurirAuthController;
use App\Http\Controllers\Api\KurirPaketController;
use App\Http\Middleware\EnsureKurirPasswordChanged;
use App\Http\Controllers\Api\KurirStatusController;
use App\Http\Controllers\Api\KurirCodController;

Route::prefix('kurir')->group(function () {
    // Autentikasi
    Route::post('/login', [KurirAuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        // Ganti password pertama dan password biasa
        Route::put('/password/pertama', [
            KurirAuthController::class,
            'gantiPasswordPertama',
        ]);

        Route::put('/password', [
            KurirAuthController::class,
            'gantiPassword',
        ]);

        Route::post('/logout', [
            KurirAuthController::class,
            'logout',
        ]);

        // Endpoint operasional kurir
        Route::middleware(EnsureKurirPasswordChanged::class)->group(function () {
            Route::get('/paket', [
                KurirPaketController::class,
                'index',
            ]);

            Route::get('/paket/{id}', [
                KurirPaketController::class,
                'show',
            ])->whereNumber('id');

            Route::put('/paket/{id}/terkirim', [
                KurirStatusController::class,
                'terkirim',
            ])->whereNumber('id');

            Route::put('/paket/{id}/gagal-kirim', [
                KurirStatusController::class,
                'gagalKirim',
            ])->whereNumber('id');

            Route::get('/cod', [
                KurirCodController::class,
                'index',
            ]);
        });
    });
});