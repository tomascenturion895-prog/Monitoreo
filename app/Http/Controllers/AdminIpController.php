<?php

namespace App\Http\Controllers;

use App\Models\BlockedIp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AdminIpController extends Controller
{
    public function index()
    {
        return view('admin.ips', ['ips' => BlockedIp::with('creator')->orderByDesc('id')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'ip' => 'required|ip',
            'reason' => 'nullable|string|max:255',
            'minutes' => 'nullable|integer|min:1|max:525600',
        ]);

        // Nunca bloquear la IP del propio admin ni el equipo local
        if (in_array($data['ip'], ['127.0.0.1', '::1', $request->ip()], true)) {
            return $this->respuesta($request, 'No se puede bloquear tu propia IP ni el equipo local.', true);
        }

        BlockedIp::updateOrCreate(
            ['ip_address' => $data['ip']],
            [
                'reason' => $data['reason'] ?? null,
                'expires_at' => isset($data['minutes']) ? now()->addMinutes((int) $data['minutes']) : null,
                'created_by' => $request->user()->id,
            ]
        );
        Log::channel('security')->notice('IP blocked', ['by' => $request->user()->id, 'ip' => $data['ip']]);

        return $this->respuesta($request, "IP {$data['ip']} bloqueada.");
    }

    public function destroy(Request $request, BlockedIp $blockedIp)
    {
        $blockedIp->delete();
        Log::channel('security')->notice('IP unblocked', ['by' => $request->user()->id, 'ip' => $blockedIp->ip_address]);

        return back()->with('status', "IP {$blockedIp->ip_address} desbloqueada.");
    }

    // Libera el bloqueo temporal automático (5 fallos = 10 min) antes de que venza
    public function release(Request $request)
    {
        $data = $request->validate(['ip' => 'required|ip']);
        Cache::forget('security:block:' . hash('sha256', $data['ip']));
        Log::channel('security')->notice('Temporary block released', ['by' => $request->user()->id, 'ip' => $data['ip']]);

        return back()->with('status', "Bloqueo temporal de {$data['ip']} liberado.");
    }

    private function respuesta(Request $request, string $mensaje, bool $error = false)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $mensaje], $error ? 422 : 200);
        }

        return $error
            ? back()->withErrors(['ip' => $mensaje])->withInput()
            : back()->with('status', $mensaje);
    }
}
