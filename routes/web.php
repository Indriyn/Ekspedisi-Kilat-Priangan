<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;

// Halaman utama diarahkan ke login.
Route::get('/', function () {
    return redirect()->route('login');
});

// Login.
Route::get('/login', [LoginController::class, 'showLoginForm'])
    ->name('login');

Route::post('/login', [LoginController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login.process');

// Halaman yang hanya dapat dibuka setelah login.
Route::middleware('auth')->group(function () {

    // Dashboard Admin.
    Route::get('/admin/dashboard', function () {
        abort_unless(auth()->user()->role === 'admin', 403);

        return view('dashboard.admin');
    })->name('admin.dashboard');

    // Dashboard Manajer.
    Route::get('/manajer/dashboard', function () {
        abort_unless(auth()->user()->role === 'manajer', 403);

        return view('dashboard.manajer');
    })->name('manajer.dashboard');

    // Logout.
    Route::post('/logout', [LoginController::class, 'logout'])
        ->name('logout');

});
