<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// /api/metrics: abierto solo desde el propio equipo (TP) o con sesión iniciada.
class AllowLocalOrAuthenticated
{
    public function handle(Request $request, Closure $next)
    {
        $local = in_array($request->ip(), ['127.0.0.1', '::1'], true);

        if (! $local && ! $request->user()) {
            abort(401, 'Autenticación requerida');
        }

        return $next($request);
    }
}
