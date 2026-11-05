<?php

namespace App\Http\Middleware;

use App\Models\BlockedIp;
use App\Models\LoginAttempt;
use Closure;
use Illuminate\Http\Request;

// Corta TODO pedido que venga de una IP bloqueada manualmente por el administrador.
class BlockedIpGuard
{
    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();

        if (BlockedIp::active()->where('ip_address', $ip)->exists()) {
            if ($request->isMethod('post') && $request->is('security-login')) {
                LoginAttempt::create([
                    'ip_address' => $ip,
                    'status' => 'blocked',
                    'user_agent' => substr($request->userAgent() ?? '', 0, 255),
                    'created_at' => now(),
                ]);
            }
            abort(403, 'Acceso bloqueado');
        }

        return $next($request);
    }
}
