<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\HandoverTransactionController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('reports', ReportController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
    Route::post('/reports/{report}/resolve', [ReportController::class, 'resolve'])->name('reports.resolve');
    Route::post('/reports/{report}/claims', [ClaimController::class, 'store'])->name('claims.store');

    // Admin & guru (staff) area.
    Route::middleware('role:admin,guru')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/laporan', [AdminController::class, 'reports'])->name('reports.index');
        Route::post('/laporan/{report}/setujui', [AdminController::class, 'approve'])->name('reports.approve');
        Route::post('/laporan/{report}/tolak', [AdminController::class, 'reject'])->name('reports.reject');

        Route::get('/verifikasi', [VerificationController::class, 'index'])->name('verifications.index');
        Route::post('/verifikasi/{report}/setujui', [VerificationController::class, 'approve'])->name('verifications.approve');
        Route::post('/verifikasi/{report}/tolak', [VerificationController::class, 'reject'])->name('verifications.reject');

        Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/kategori/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/lokasi', [LocationController::class, 'index'])->name('locations.index');
        Route::post('/lokasi', [LocationController::class, 'store'])->name('locations.store');
        Route::get('/lokasi/{location}/edit', [LocationController::class, 'edit'])->name('locations.edit');
        Route::put('/lokasi/{location}', [LocationController::class, 'update'])->name('locations.update');
        Route::delete('/lokasi/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');

        Route::get('/klaim', [ClaimController::class, 'index'])->name('claims.index');
        Route::post('/klaim/{claim}/setujui', [ClaimController::class, 'approve'])->name('claims.approve');
        Route::post('/klaim/{claim}/tolak', [ClaimController::class, 'reject'])->name('claims.reject');
        Route::delete('/klaim/{claim}', [ClaimController::class, 'destroy'])->name('claims.destroy');

        Route::get('/serah-terima', [HandoverTransactionController::class, 'index'])->name('handovers.index');
        Route::post('/serah-terima', [HandoverTransactionController::class, 'store'])->name('handovers.store');
        Route::get('/serah-terima/{handover}/bukti', [HandoverTransactionController::class, 'receipt'])->name('handovers.receipt');
        Route::delete('/serah-terima/{handover}', [HandoverTransactionController::class, 'destroy'])->name('handovers.destroy');

        Route::get('/export/laporan/excel', [ExportController::class, 'reportsExcel'])->name('export.reports.excel');
    });

    // Admin only area.
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'create']);
    });
});

