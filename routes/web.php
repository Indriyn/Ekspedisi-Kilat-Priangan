<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\KurirController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\TarifController;
use App\Http\Controllers\PaketController;
use App\Http\Controllers\CodController;
use App\Http\Controllers\PublicTrackingController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PelangganImportController;
use App\Http\Controllers\KurirImportController;
use App\Http\Controllers\PaketHistorisImportController;
use App\Http\Controllers\Auth\PasswordController;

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

// Ganti password Admin dan Manajer.
Route::middleware('auth')->group(function () {

    Route::get('/ganti-password', [PasswordController::class, 'edit'])
        ->name('password.edit');

    Route::put('/ganti-password', [PasswordController::class, 'update'])
        ->name('password.update');

});

// Halaman cek resi publik tanpa login.
Route::get('/tracking', [PublicTrackingController::class, 'index'])
    ->middleware('throttle:30,1')
    ->name('tracking.index');


// Admin: memiliki akses CRUD pelanggan
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {

    // Import CSV pelanggan.
    Route::get('/pelanggan/import', [PelangganImportController::class, 'index'])
        ->name('pelanggan.import');

    Route::post('/pelanggan/import', [PelangganImportController::class, 'import'])
        ->name('pelanggan.import.process');

    // Data pelanggan.
    Route::get('/pelanggan', [PelangganController::class, 'indexAdmin'])
        ->name('pelanggan.index');

    Route::get('/pelanggan/tambah', [PelangganController::class, 'create'])
        ->name('pelanggan.create');

    Route::post('/pelanggan', [PelangganController::class, 'store'])
        ->name('pelanggan.store');

    Route::get('/pelanggan/{pelanggan}/edit', [PelangganController::class, 'edit'])
        ->name('pelanggan.edit');

    Route::put('/pelanggan/{pelanggan}', [PelangganController::class, 'update'])
        ->name('pelanggan.update');

    Route::delete('/pelanggan/{pelanggan}', [PelangganController::class, 'destroy'])
        ->name('pelanggan.destroy');

    Route::get('/pelanggan/{pelanggan}', [PelangganController::class, 'show'])
        ->name('pelanggan.show');

    // Route paket.
    Route::get('/paket/tambah', [PaketController::class, 'create'])
        ->name('paket.create');

    Route::post('/paket/validasi', [PaketController::class, 'validateInput'])
        ->name('paket.validasi');

    Route::post('/paket/cek-zona', [PaketController::class, 'cekZona'])
        ->name('paket.cek-zona');
    
    // Halaman khusus Penugasan Kurir.
    Route::get('/penugasan', [PaketController::class, 'penugasan'])
        ->name('penugasan.index');

    // Import CSV paket historis harus sebelum route dinamis {paket}.
    Route::get('/paket/import-historis', [PaketHistorisImportController::class, 'index'])
        ->name('paket.import-historis');

    Route::post('/paket/import-historis', [PaketHistorisImportController::class, 'import'])
        ->name('paket.import-historis.process');

    // Data paket.
    Route::get('/paket', [PaketController::class, 'index'])
        ->name('paket.index');

    Route::get('/paket/{paket}', [PaketController::class, 'show'])
        ->name('paket.show');

    Route::patch('/paket/{paket}/status', [PaketController::class, 'updateStatus'])
        ->name('paket.update-status');

    Route::post('/paket/{paket}/penugasan', [PaketController::class, 'assignKurir'])
        ->name('paket.assign-kurir');

    // Pengelolaan setoran COD oleh Admin.
    Route::get('/cod', [CodController::class, 'index'])
        ->name('cod.index');

    Route::post('/cod/{paket}/setor', [CodController::class, 'setor'])
        ->name('cod.setor');

    // Import CSV kurir.
    Route::get('/kurir/import', [KurirImportController::class, 'index'])
        ->name('kurir.import');

    Route::post('/kurir/import', [KurirImportController::class, 'import'])
        ->name('kurir.import.process');

});



// Manajer: hanya dapat melihat data pelanggan
Route::middleware(['auth', 'role:manajer'])->prefix('manajer')->name('manajer.')->group(function () {

    Route::get('/pelanggan', [PelangganController::class, 'indexManajer'])
        ->name('pelanggan.index');

    // Rekap COD per kurir untuk Manager.
    Route::get('/cod/rekap', [CodController::class, 'rekap'])
        ->name('cod.rekap');

    // Laporan pengiriman khusus Manajer.
    Route::get('/laporan/pengiriman', [LaporanController::class, 'pengiriman'])
        ->name('laporan.pengiriman');

    // Laporan pendapatan zona khusus Manajer.
    Route::get('/laporan/pendapatan-zona', [LaporanController::class, 'pendapatanZona'])
        ->name('laporan.pendapatan-zona');

});

// Dashboard Admin.
Route::get('/admin/dashboard', function () {
    return view('dashboard.admin');
})->middleware(['auth', 'role:admin'])->name('admin.dashboard');

// Dashboard Manajer.
Route::get('/manajer/dashboard', function () {
    return view('dashboard.manajer');
})->middleware(['auth', 'role:manajer'])->name('manajer.dashboard');

// Admin: mengelola data kurir.
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/kurir', [KurirController::class, 'indexAdmin'])
            ->name('kurir.index');

        Route::get('/kurir/tambah', [KurirController::class, 'create'])
            ->name('kurir.create');

        Route::post('/kurir', [KurirController::class, 'store'])
            ->name('kurir.store');

        Route::get('/kurir/{kurir}/edit', [KurirController::class, 'edit'])
            ->name('kurir.edit');

        Route::put('/kurir/{kurir}', [KurirController::class, 'update'])
            ->name('kurir.update');

        Route::patch('/kurir/{kurir}/status', [KurirController::class, 'toggleStatus'])
            ->name('kurir.status');

        Route::patch('/kurir/{kurir}/reset-password', [KurirController::class, 'resetPassword'])
            ->name('kurir.reset-password');
    });

// Manajer: hanya melihat data kurir.
Route::middleware(['auth', 'role:manajer'])
    ->prefix('manajer')
    ->name('manajer.')
    ->group(function () {

        Route::get('/kurir', [KurirController::class, 'indexManajer'])
            ->name('kurir.index');
    });

// Admin: hanya melihat zona dan tarif.
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/tarif', [TarifController::class, 'indexAdmin'])
            ->name('tarif.index');
    });

// Manajer: mengelola tarif.
Route::middleware(['auth', 'role:manajer'])
    ->prefix('manajer')
    ->name('manajer.')
    ->group(function () {

        Route::get('/tarif', [TarifController::class, 'indexManajer'])
            ->name('tarif.index');

        Route::get('/tarif/tambah', [TarifController::class, 'create'])
            ->name('tarif.create');

        Route::post('/tarif', [TarifController::class, 'store'])
            ->name('tarif.store');
    });

// Logout.
Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
