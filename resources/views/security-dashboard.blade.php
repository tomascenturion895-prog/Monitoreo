@extends('layouts.app')

@section('title', 'Seguridad')

@section('styles')
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; }
    .stat .label { color: var(--muted); font-size: 13px; font-weight: 500; }
    .stat .num { font-size: 34px; font-weight: 700; margin-top: 2px; font-variant-numeric: tabular-nums; }
    .stat.success .num { color: var(--ok); }
    .stat.failed .num { color: var(--warn); }
    .stat.blocked .num { color: var(--bad); }
    .live { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: var(--muted); }
    .dot { width: 9px; height: 9px; border-radius: 50%; background: var(--ok); }
    .live.off .dot { background: var(--bad); }
@endsection

@section('content')
    <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px">
        <div>
            <h1>Panel de seguridad</h1>
            <p class="sub" style="margin:0">Intentos de autenticación de las últimas 24 horas.</p>
        </div>
        <div class="live off" id="live"><span class="dot"></span><span id="live-mode">Conectando…</span></div>
    </div>
    <div id="msg" class="flash" style="display:none;margin-top:16px"></div>

    <div class="stats" style="margin-top:20px">
        <div class="card stat success"><div class="label">Exitosos</div><div class="num" id="n-success">{{ $stats['success'] }}</div></div>
        <div class="card stat failed"><div class="label">Fallidos</div><div class="num" id="n-failed">{{ $stats['failed'] }}</div></div>
        <div class="card stat blocked"><div class="label">Bloqueados</div><div class="num" id="n-blocked">{{ $stats['blocked'] }}</div></div>
    </div>

    <h2>IP sospechosas (últimos 5 minutos)</h2>
    <div class="card table-wrap">
        <table>
            <thead><tr><th>IP</th><th>Fallos</th><th>Clasificación</th><th></th></tr></thead>
            <tbody id="t-susp"></tbody>
        </table>
    </div>

    <h2>Últimos eventos</h2>
    <div class="card table-wrap">
        <table>
            <thead><tr><th>Fecha</th><th>IP</th><th>Estado</th><th></th></tr></thead>
            <tbody id="t-recent"></tbody>
        </table>
    </div>
@endsection

@push('scripts')
<script>
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const badge = { success: 'ok', failed: 'warn', blocked: 'bad' };

    function esc(v) { const d = document.createElement('div'); d.textContent = v; return d.innerHTML; }

    function btnBloquear(ip) {
        return '<button class="btn btn-sm btn-danger" data-ip="' + esc(ip) + '">Bloquear IP</button>';
    }

    function pintar(d) {
        for (const k of ['success', 'failed', 'blocked']) document.getElementById('n-' + k).textContent = d.stats[k];

        document.getElementById('t-susp').innerHTML = d.suspiciousIps.length
            ? d.suspiciousIps.map(i => '<tr><td>' + esc(i.ip_address) + '</td><td>' + i.total + '</td><td><span class="badge '
                + (i.level === 'CRÍTICO' ? 'bad' : 'warn') + '">' + i.level + '</span></td><td>' + btnBloquear(i.ip_address) + '</td></tr>').join('')
            : '<tr><td colspan="4" class="empty">Sin IP sospechosas</td></tr>';

        document.getElementById('t-recent').innerHTML = d.recent.length
            ? d.recent.map(r => '<tr><td>' + esc(r.created_at) + '</td><td>' + esc(r.ip_address) + '</td><td><span class="badge '
                + (badge[r.status] || 'warn') + '">' + esc(r.status) + '</span></td><td>' + btnBloquear(r.ip_address) + '</td></tr>').join('')
            : '<tr><td colspan="4" class="empty">Todavía no hay eventos</td></tr>';
    }

    let pendiente = null;
    async function recargar() {
        const res = await fetch('/security-dashboard/datos', { headers: { 'Accept': 'application/json' } });
        if (res.ok) pintar(await res.json());
    }
    function recargarPronto() { clearTimeout(pendiente); pendiente = setTimeout(recargar, 300); }

    function aviso(texto, ok) {
        const m = document.getElementById('msg');
        m.textContent = texto; m.className = 'flash ' + (ok ? 'ok' : 'bad'); m.style.display = 'block';
    }

    // Bloqueo manual de una IP desde las tablas
    document.addEventListener('click', async (ev) => {
        const b = ev.target.closest('button[data-ip]');
        if (!b) return;
        const minutos = prompt('¿Cuántos minutos bloquear ' + b.dataset.ip + '? (vacío = permanente)', '60');
        if (minutos === null) return;
        const res = await fetch('/admin/ips', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ ip: b.dataset.ip, minutes: minutos === '' ? null : Number(minutos), reason: 'Bloqueo desde el panel' }),
        });
        const j = await res.json().catch(() => ({}));
        aviso(j.message || (res.ok ? 'IP bloqueada.' : 'No se pudo bloquear.'), res.ok);
    });

    pintar(@json(['stats' => $stats, 'suspiciousIps' => $suspiciousIps, 'recent' => $recent]));
    setInterval(recargar, 30000); // respaldo si el WebSocket no está disponible

    const rt = window.MonitorRealtime;
    const modo = (t, ok) => { document.getElementById('live-mode').textContent = t; document.getElementById('live').classList.toggle('off', !ok); };
    if (rt) {
        rt.subscribe('security.events').bind('security.event', recargarPronto);
        const estado = (st) => st === 'connected' ? modo('En vivo · WebSocket', true) : modo(st === 'connecting' ? 'Conectando…' : 'WebSocket caído', false);
        rt.onState(estado); estado(rt.state());
    } else { modo('Sin WebSocket', false); }
</script>
@endpush
