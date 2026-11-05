<?php

namespace App\Http\Controllers;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

// Login mínimo: el registro de eventos lo hace el listener RecordSecurityAuthentication
// y el bloqueo por IP lo hace el middleware SecurityLoginGuard.
class SecurityLoginController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // Cuenta bloqueada por el admin (solo se informa si la contraseña es correcta,
        // para no revelar a un atacante qué correos existen).
        $user = User::where('email', $data['email'])->first();
        if ($user && $user->isBlocked() && Hash::check($data['password'], $user->password)) {
            LoginAttempt::create([
                'identifier_hash' => hash('sha256', mb_strtolower($data['email'])),
                'ip_address' => $request->ip(),
                'status' => 'blocked',
                'user_agent' => substr($request->userAgent() ?? '', 0, 255),
                'created_at' => now(),
            ]);
            Log::channel('security')->warning('Login attempt on blocked account', ['ip' => $request->ip()]);

            return $this->rechazo($request, 'Tu cuenta fue bloqueada. Contactá al administrador.', 403);
        }

        if (Auth::attempt($data)) {
            $request->session()->regenerate();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Autenticación correcta']);
            }

            return redirect()->intended(
                Gate::allows('viewSecurityDashboard') ? '/security-dashboard' : '/monitoreo'
            );
        }

        return $this->rechazo($request, 'Credenciales inválidas', 401);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/security-login');
    }

    private function rechazo(Request $request, string $mensaje, int $status)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $mensaje], $status);
        }

        return back()->withErrors(['email' => $mensaje])->onlyInput('email');
    }
}
