<?php

namespace App\Http\Controllers;

use App\Events\AccountBlocked;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminUserController extends Controller
{
    public function index()
    {
        return view('admin.usuarios', ['users' => User::orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:10|max:100',
        ]);

        $user = User::create($data);
        Log::channel('security')->notice('User created', ['by' => $request->user()->id, 'user' => $user->id]);

        return back()->with('status', "Usuario {$user->email} creado.");
    }

    public function block(Request $request, User $user)
    {
        if ($user->id === $request->user()->id || $user->isAdmin()) {
            return back()->withErrors(['user' => 'No se puede bloquear a un administrador.']);
        }

        $user->forceFill(['blocked_at' => now()])->save();
        Log::channel('security')->notice('User blocked', ['by' => $request->user()->id, 'user' => $user->id]);

        try {
            AccountBlocked::dispatch($user->id); // cierra la pantalla del usuario al instante
        } catch (\Throwable $e) {
            Log::warning('No se pudo emitir AccountBlocked', ['error' => $e->getMessage()]);
        }

        return back()->with('status', "{$user->email} bloqueado.");
    }

    public function unblock(Request $request, User $user)
    {
        $user->forceFill(['blocked_at' => null])->save();
        Log::channel('security')->notice('User unblocked', ['by' => $request->user()->id, 'user' => $user->id]);

        return back()->with('status', "{$user->email} desbloqueado.");
    }
}
