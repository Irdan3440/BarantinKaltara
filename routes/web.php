<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MonitoringLogController;
use App\Http\Controllers\Admin\SpeciesController;
use App\Http\Controllers\Admin\TankController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Public\AquariumCatalogController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Portal Pengunjung (Public Showcase — Tanpa Login)
|--------------------------------------------------------------------------
*/
Route::get('/', [AquariumCatalogController::class, 'index'])
    ->name('public.catalog.index');

Route::get('/spesies/{slug}', [AquariumCatalogController::class, 'show'])
    ->name('public.species.show');

/*
|--------------------------------------------------------------------------
| Autentikasi Petugas & Admin
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Panel Internal Admin & Petugas Karantina (RBAC: superadmin, petugas)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:superadmin,petugas'])
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        // Endpoint AI Auto-Fill Taksonomi, Cetak & Unduh QR Code
        Route::post('/spesies/ai-autofill', [SpeciesController::class, 'autoFillTaxonomy'])
            ->name('species.ai-autofill');
        Route::get('/spesies/qr-print', [SpeciesController::class, 'printQrSheet'])
            ->name('species.qr-print');
        Route::get('/spesies/{species}/qr-download', [SpeciesController::class, 'downloadQr'])
            ->name('species.qr-download');

        Route::resource('spesies', SpeciesController::class)
            ->parameters(['spesies' => 'species'])
            ->names('species')
            ->except(['show']);

        Route::resource('tangki', TankController::class)
            ->parameters(['tangki' => 'tank'])
            ->names('tanks')
            ->except(['show']);

        Route::resource('monitoring', MonitoringLogController::class)
            ->only(['index', 'create', 'store', 'destroy']);

        // Manajemen Akun Petugas & Admin (Khusus Superadmin)
        Route::middleware('role:superadmin')->group(function (): void {
            Route::resource('petugas', UserController::class)
                ->parameters(['petugas' => 'user'])
                ->names('users')
                ->except(['show']);
        });
    });
