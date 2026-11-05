<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Si el administrador bloquea a un usuario con sesión abierta, la sesión se cierra en el próximo pedido.
class EnsureUserNotBlocked
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->isBlocked()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(403, 'Cuenta bloqueada');
            }

            return redirect('/security-login')
                ->withErrors(['email' => 'Tu cuenta fue bloqueada. Contactá al administrador.']);
        }

        return $next($request);
    }
}
