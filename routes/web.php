<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StudioController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'studio' : 'login'));
Route::get('/demo', DemoController::class)->name('demo');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::get('/register', [AuthController::class, 'show'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});
Route::post('/webhooks/pixelforge', WebhookController::class);
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/studio', [StudioController::class, 'index'])->name('studio');
    Route::get('/history', [StudioController::class, 'history'])->name('history');
    Route::post('/estimate', [StudioController::class, 'estimate'])->middleware('throttle:60,1');
    Route::post('/generations', [StudioController::class, 'store'])->middleware('throttle:15,1');
    Route::get('/generations/status', [StudioController::class, 'refresh'])->middleware('throttle:30,1');
    Route::post('/credits', [StudioController::class, 'topup'])->middleware('throttle:10,1');
    Route::get('/report', ReportController::class)->name('report');
});
