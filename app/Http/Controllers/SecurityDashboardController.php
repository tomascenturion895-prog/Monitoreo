<?php

namespace App\Http\Controllers;

use App\Models\LoginAttempt;
use Illuminate\Support\Facades\DB;

class SecurityDashboardController extends Controller
{
    public function index()
    {
        return view('security-dashboard', $this->payload());
    }

    // JSON para refrescar el panel cuando llega un evento por WebSocket
    public function data()
    {
        return response()->json($this->payload());
    }

    private function payload(): array
    {
        $since = now()->subDay();
        $stats = [];
        foreach (['success', 'failed', 'blocked'] as $status) {
            $stats[$status] = LoginAttempt::where('status', $status)
                ->where('created_at', '>=', $since)->count();
        }

        $suspiciousIps = LoginAttempt::select('ip_address', DB::raw('COUNT(*) as total'))
            ->where('status', 'failed')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->groupBy('ip_address')
            ->havingRaw('COUNT(*) >= 3')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($i) => [
                'ip_address' => $i->ip_address,
                'total' => (int) $i->total,
                'level' => $i->total >= 5 ? 'CRÍTICO' : 'ALERTA',
            ])->all();

        $recent = LoginAttempt::orderByDesc('id')->limit(20)->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'created_at' => $r->created_at->format('Y-m-d H:i:s'),
                'ip_address' => $r->ip_address,
                'status' => $r->status,
            ])->all();

        return compact('stats', 'suspiciousIps', 'recent');
    }
}
