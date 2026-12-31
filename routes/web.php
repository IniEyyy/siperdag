<?php

use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TradeRecordController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::post('/dashboard/rebuild-ringkasan', [DashboardController::class, 'rebuildSummary'])->name('summary.rebuild')->middleware('role:verifikator');

    Route::get('/records', [TradeRecordController::class, 'index'])->name('records.index');
    Route::get('/records/create', [TradeRecordController::class, 'create'])->name('records.create')->middleware('role:operator');
    Route::get('/records/{record}', [TradeRecordController::class, 'show'])->name('records.show');

    Route::middleware('role:operator')->group(function () {
        Route::post('/records', [TradeRecordController::class, 'store'])->name('records.store');
        Route::get('/records/{record}/edit', [TradeRecordController::class, 'edit'])->name('records.edit');
        Route::put('/records/{record}', [TradeRecordController::class, 'update'])->name('records.update');
        Route::get('/uploads', [UploadController::class, 'create'])->name('uploads.create');
        Route::post('/uploads/validate', [UploadController::class, 'validateFile'])->name('uploads.validate');
        Route::post('/uploads', [UploadController::class, 'store'])->name('uploads.store');
    });

    Route::middleware('role:verifikator')->group(function () {
        Route::get('/verification', [VerificationController::class, 'index'])->name('verification.index');
        Route::post('/verification/{record}/approve', [VerificationController::class, 'approve'])->name('verification.approve');
        Route::post('/verification/{record}/reject', [VerificationController::class, 'reject'])->name('verification.reject');
        Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/audit/record', [AuditLogController::class, 'recordHistory'])->name('audit.record');
    });

    Route::get('/assistant', [AssistantController::class, 'index'])->name('assistant.index');
    Route::post('/assistant', [AssistantController::class, 'ask'])->name('assistant.ask');
});

// REST API ada di routes/api.php (lihat docs/API.md)
