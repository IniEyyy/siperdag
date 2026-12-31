<?php

use App\Http\Controllers\Api\TradeRecordApiController;
use Illuminate\Support\Facades\Route;

// REST API: data terpublikasi dapat dibaca tanpa login (read-only).
// Endpoint tulis memakai auth sesi (cookie) agar role akun web tetap berlaku.
Route::middleware('throttle:api-public')->group(function () {
    Route::get('/trade-records', [TradeRecordApiController::class, 'index'])->name('api.trade-records.index');
    Route::get('/trade-records/{record}', [TradeRecordApiController::class, 'show'])->name('api.trade-records.show');
});

Route::middleware('auth:web')->group(function () {
    Route::post('/trade-records', [TradeRecordApiController::class, 'store'])->name('api.trade-records.store');
});
