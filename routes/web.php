<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/monitoreo');

use App\Http\Controllers\ServerController;

// El monitor ahora requiere sesión (se expone por tunnel)
Route::middleware('auth')->group(function () {
    Route::get('/servidor', [ServerController::class, 'index']);
    Route::get('/monitoreo', [ServerController::class, 'index']);
});

use App\Http\Controllers\AdminIpController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\SecurityDashboardController;
use App\Http\Controllers\SecurityLoginController;
use App\Http\Middleware\SecurityLoginGuard;

Route::get('/security-login', fn () => view('security-login'))
    ->middleware('guest')->name('login');

Route::post('/security-login', [SecurityLoginController::class, 'login'])
    ->middleware(['guest', SecurityLoginGuard::class]);

Route::post('/security-logout', [SecurityLoginController::class, 'logout'])
    ->middleware('auth');

Route::middleware(['auth', 'can:viewSecurityDashboard'])->group(function () {
    Route::get('/security-dashboard', [SecurityDashboardController::class, 'index']);
    Route::get('/security-dashboard/datos', [SecurityDashboardController::class, 'data']);

    Route::get('/admin/usuarios', [AdminUserController::class, 'index']);
    Route::post('/admin/usuarios', [AdminUserController::class, 'store']);
    Route::post('/admin/usuarios/{user}/bloquear', [AdminUserController::class, 'block']);
    Route::post('/admin/usuarios/{user}/desbloquear', [AdminUserController::class, 'unblock']);

    Route::get('/admin/ips', [AdminIpController::class, 'index']);
    Route::post('/admin/ips', [AdminIpController::class, 'store']);
    Route::post('/admin/ips/liberar', [AdminIpController::class, 'release']);
    Route::delete('/admin/ips/{blockedIp}', [AdminIpController::class, 'destroy']);
});
