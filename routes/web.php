<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Guest (tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('/', [GuestController::class, 'home'])->name('home');

/*
|--------------------------------------------------------------------------
| Login (hanya untuk yang belum login)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

/*
|--------------------------------------------------------------------------
| Halaman yang butuh login
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // /dashboard hanya mengarahkan ke dashboard sesuai role
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:admin_prodi')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
    });

    Route::middleware('role:dosen')->prefix('dosen')->name('dosen.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'dosen'])->name('dashboard');
    });

    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('/anggota/dashboard', [DashboardController::class, 'anggota'])->name('anggota.dashboard');

        // Panel pengurus: mahasiswa yang punya jabatan pengurus
        Route::middleware('pengurus')->prefix('pengurus')->name('pengurus.')->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'pengurus'])->name('dashboard');
        });
    });
});
