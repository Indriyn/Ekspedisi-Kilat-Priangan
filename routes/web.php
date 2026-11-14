<?php

use App\Http\Controllers\PelangganController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;

// Halaman utama diarahkan ke login.
Route::get('/', function () {
    return redirect()->route('login');
});

// Halaman login.
Route::get('/login', [LoginController::class, 'showLoginForm'])
    ->name('login');

// Proses login.
Route::post('/login', [LoginController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login.process');

// Admin: memiliki akses CRUD pelanggan
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/pelanggan', [PelangganController::class, 'indexAdmin'])
        ->name('pelanggan.index');

    Route::get('/pelanggan/tambah', [PelangganController::class, 'create'])
        ->name('pelanggan.create');

    Route::post('/pelanggan', [PelangganController::class, 'store'])
        ->name('pelanggan.store');

    Route::get('/pelanggan/{pelanggan}', [PelangganController::class, 'show'])
        ->name('pelanggan.show');

    Route::get('/pelanggan/{pelanggan}/edit', [PelangganController::class, 'edit'])
        ->name('pelanggan.edit');

    Route::put('/pelanggan/{pelanggan}', [PelangganController::class, 'update'])
        ->name('pelanggan.update');

    Route::delete('/pelanggan/{pelanggan}', [PelangganController::class, 'destroy'])
        ->name('pelanggan.destroy');
});

// Manajer: hanya dapat melihat data pelanggan
Route::middleware(['auth', 'role:manajer'])->prefix('manajer')->name('manajer.')->group(function () {

    Route::get('/pelanggan', [PelangganController::class, 'indexManajer'])
        ->name('pelanggan.index');

});

// Dashboard Admin.
Route::get('/admin/dashboard', function () {
    return view('dashboard.admin');
})->middleware(['auth', 'role:admin'])->name('admin.dashboard');

// Dashboard Manajer.
Route::get('/manajer/dashboard', function () {
    return view('dashboard.manajer');
})->middleware(['auth', 'role:manajer'])->name('manajer.dashboard');

// Logout.
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
