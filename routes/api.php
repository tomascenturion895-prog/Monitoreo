<?php

use App\Http\Controllers\ServerController;
use App\Http\Middleware\AllowLocalOrAuthenticated;
use Illuminate\Support\Facades\Route;

// Abierto desde el propio equipo (TP) o con sesión; el grupo "web" aporta la sesión.
Route::middleware(['web', AllowLocalOrAuthenticated::class, 'throttle:60,1'])
    ->get('/metrics', [ServerController::class, 'api']); // máximo 60 pedidos por minuto
