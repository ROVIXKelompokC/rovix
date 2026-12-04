<?php

use App\Http\Controllers\Admin\DistrictController;
use App\Http\Controllers\Admin\ReportVerificationController;
use App\Http\Controllers\Admin\ReportCategoryController;
use App\Http\Controllers\FieldWorkOrderController;
use App\Http\Controllers\Admin\WorkOrderController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RatingController;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Autentikasi & Registrasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Redirector Dasbor sesuai Role RBAC
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

// =========================================================================
// 1. ROLE: ADMIN DINAS PU (Management Dashboard & Master Data RBAC)
// =========================================================================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'adminDashboard'])->name('dashboard');

    // CRUD Pengguna & Role RBAC (SCRUM-106, SCRUM-110, & SCRUM-114)
    Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);

    // GUNTUR - Master Data Wilayah & Zonasi Kecamatan (SCRUM-30, SCRUM-34, SCRUM-78 & SCRUM-82)
    Route::resource('districts', DistrictController::class);

    // SCRUM-8, SCRUM-9, SCRUM-62 & SCRUM-66: Modul Verifikasi Laporan, Peta GIS Leaflet.js, & Audit Log (Hafiz)
    Route::get('/verification', [ReportVerificationController::class, 'index'])->name('verification.index');
    Route::get('/verification/{id}/edit', [ReportVerificationController::class, 'edit'])->name('verification.edit');
    Route::match(['put', 'patch'], '/verification/{id}', [ReportVerificationController::class, 'update'])->name('verification.update');
    Route::delete('/verification/{id}', [ReportVerificationController::class, 'destroy'])->name('verification.destroy');
    Route::get('/verification/{id}', [ReportVerificationController::class, 'show'])->name('verification.show');
    Route::post('/verification/{id}/approve', [ReportVerificationController::class, 'approve'])->name('verification.approve');
    Route::post('/verification/{id}/reject', [ReportVerificationController::class, 'reject'])->name('verification.reject');
    Route::post('/verification/{id}/merge', [ReportVerificationController::class, 'mergeDuplicate'])->name('verification.merge');
    Route::post('/verification/{id}/archive', [ReportVerificationController::class, 'archive'])->name('verification.archive');
    Route::post('/verification/{id}/restore', [ReportVerificationController::class, 'restore'])->name('verification.restore');
    Route::patch('/verification/{id}/audit-logs/{logId}', [ReportVerificationController::class, 'updateAuditNote'])->name('verification.audit-logs.update');

    // Alias rute jamak (/admin/verifications) untuk kompatibilitas navigasi sidebar
    Route::get('/verifications', [ReportVerificationController::class, 'index'])->name('verifications.index');
    Route::get('/verifications/{id}/edit', [ReportVerificationController::class, 'edit'])->name('verifications.edit');
    Route::match(['put', 'patch'], '/verifications/{id}', [ReportVerificationController::class, 'update'])->name('verifications.update');
    Route::delete('/verifications/{id}', [ReportVerificationController::class, 'destroy'])->name('verifications.destroy');
    Route::get('/verifications/{id}', [ReportVerificationController::class, 'show'])->name('verifications.show');
    Route::post('/verifications/{id}/approve', [ReportVerificationController::class, 'approve'])->name('verifications.approve');
    Route::post('/verifications/{id}/reject', [ReportVerificationController::class, 'reject'])->name('verifications.reject');
    Route::post('/verifications/{id}/merge', [ReportVerificationController::class, 'mergeDuplicate'])->name('verifications.merge');
    Route::post('/verifications/{id}/archive', [ReportVerificationController::class, 'archive'])->name('verifications.archive');
    Route::post('/verifications/{id}/restore', [ReportVerificationController::class, 'restore'])->name('verifications.restore');
    Route::patch('/verifications/{id}/audit-logs/{logId}', [ReportVerificationController::class, 'updateAuditNote'])->name('verifications.audit-logs.update');

    // SCRUM-38 & SCRUM-42: Modul Disposisi SPK Digital (Ersa)
    Route::get('/work-orders', [WorkOrderController::class, 'index'])->name('work-orders.index');
    Route::get('/work-orders/create', [WorkOrderController::class, 'create'])->name('work-orders.create');
    Route::post('/work-orders', [WorkOrderController::class, 'store'])->name('work-orders.store');
    Route::get('/work-orders/{workOrder}', [WorkOrderController::class, 'show'])->name('work-orders.show');
    // SCRUM-90 (Sprint 2): Pembatalan SPK yang salah terbit
    Route::delete('/work-orders/{workOrder}', [WorkOrderController::class, 'destroy'])->name('work-orders.destroy');

    // TIPA - Modul Master Kategori Kerusakan (SCRUM-22 & SCRUM-26)
    Route::get('/categories', [ReportCategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [ReportCategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [ReportCategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}/edit', [ReportCategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [ReportCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [ReportCategoryController::class, 'destroy'])->name('categories.destroy');

    // NASWA - Modul Rating & Evaluasi Warga (SCRUM-46, SCRUM-50, & SCRUM-98 Moderasi Delete)
    Route::get('/ratings', [RatingController::class, 'index'])->name('ratings.index');
    Route::delete('/ratings/{id}', [RatingController::class, 'destroy'])->name('ratings.destroy');
});

// =========================================================================
// 2. ROLE: PETUGAS LAPANGAN (Responsive Field View)
// =========================================================================
Route::middleware(['auth', 'role:petugas,admin'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'petugasDashboard'])->name('dashboard');
    Route::get('/history', [DashboardController::class, 'petugasHistory'])->name('history');
    Route::get('/work-orders/{workOrder}', [FieldWorkOrderController::class, 'show'])->name('work-orders.show');

    // SCRUM-86 (Sprint 2): Update progres SPK & bukti foto After oleh petugas
    Route::get('/work-orders', [FieldWorkOrderController::class, 'index'])->name('work-orders.index');
    Route::patch('/work-orders/{workOrder}', [FieldWorkOrderController::class, 'update'])->name('work-orders.update');
});

// =========================================================================
// 3. ROLE: WARGA PELAPOR (Public Citizen Portal)
// =========================================================================
Route::middleware(['auth', 'role:warga,admin'])->prefix('warga')->name('warga.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'wargaDashboard'])->name('dashboard');

    // SCRUM-6, SCRUM-7, SCRUM-54, & SCRUM-58: Pengajuan, Riwayat, Edit, & Pembatalan Laporan Aduan Warga
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/create', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
    Route::get('/reports/{id}/edit', [ReportController::class, 'edit'])->name('reports.edit');
    Route::match(['put', 'patch'], '/reports/{id}', [ReportController::class, 'update'])->name('reports.update');
    Route::delete('/reports/{id}', [ReportController::class, 'destroy'])->name('reports.destroy');
    Route::get('/reports/{id}', [ReportController::class, 'show'])->name('reports.show');

    // NASWA - Modul Rating & Evaluasi Warga (SCRUM-46, SCRUM-50, SCRUM-94 Update, & SCRUM-98 Delete)
    Route::get('/ratings', [RatingController::class, 'index'])->name('ratings.index');
    Route::get('/ratings/{id}/edit', [RatingController::class, 'edit'])->name('ratings.edit');
    Route::match(['put', 'patch'], '/ratings/{id}', [RatingController::class, 'update'])->name('ratings.update');
    Route::delete('/ratings/{id}', [RatingController::class, 'destroy'])->name('ratings.destroy');
});

// ==================================================
// Modul Rating & Evaluasi Warga (Naswa - SCRUM-46, SCRUM-50, SCRUM-94, & SCRUM-98)
// ==================================================
Route::middleware('auth')->group(function () {
    Route::get('/ratings', [RatingController::class, 'index'])->name('ratings.index');
    Route::get('/reports/{report}/rate', [RatingController::class, 'create'])->name('ratings.create');
    Route::post('/ratings', [RatingController::class, 'store'])->name('ratings.store');
    Route::get('/ratings/{id}/edit', [RatingController::class, 'edit'])->name('ratings.edit');
    Route::match(['put', 'patch'], '/ratings/{id}', [RatingController::class, 'update'])->name('ratings.update');
    Route::delete('/ratings/{id}', [RatingController::class, 'destroy'])->name('ratings.destroy');
});