@extends('layouts.app')

@section('title', 'Monitoreo')

@section('styles')
    .head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; }
    .live { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: var(--muted); }
    .dot { width: 9px; height: 9px; border-radius: 50%; background: var(--ok); animation: pulse 2s infinite; }
    .live.off .dot { background: var(--bad); animation: none; }
    @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(22,163,74,.5); } 70% { box-shadow: 0 0 0 8px rgba(22,163,74,0); } 100% { box-shadow: 0 0 0 0 rgba(22,163,74,0); } }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; }
    .label { color: var(--muted); font-size: 13px; font-weight: 500; }
    .value { font-size: 28px; font-weight: 700; margin-top: 4px; font-variant-numeric: tabular-nums; }
    .value.text { font-size: 20px; word-break: break-word; }
    .unit { font-size: 15px; font-weight: 500; color: var(--muted); }
    .bar { height: 8px; background: var(--track); border-radius: 999px; overflow: hidden; margin-top: 12px; }
    .bar > span { display: block; height: 100%; width: 0; background: var(--ok); border-radius: 999px; transition: width .6s ease, background .3s; }
    .bar > span.warn { background: var(--warn); }
    .bar > span.bad { background: var(--bad); }
    .hint { color: var(--muted); font-size: 12px; margin-top: 8px; }
@endsection

@section('content')
    <div class="head">
        <div>
            <h1>Monitoreo del servidor</h1>
            <p class="sub" style="margin:0">Datos leídos del sistema operativo en tiempo casi real.</p>
        </div>
        <div class="live" id="live"><span class="dot"></span>
            <span><span id="live-mode">Conectando…</span> · Última lectura: <strong id="at">{{ $data['at'] }}</strong></span>
        </div>
    </div>

    <h2>Equipo</h2>
    <div class="grid">
        <div class="card">
            <div class="label">Nombre del equipo</div>
            <div class="value text">{{ $data['hostname'] }}</div>
        </div>
        <div class="card">
            <div class="label">Sistema operativo</div>
            <div class="value text">{{ $data['os'] }}</div>
        </div>
        <div class="card">
            <div class="label">Versión de PHP</div>
            <div class="value text">{{ $data['php'] }}</div>
        </div>
        <div class="card">
            <div class="label">Encendido hace</div>
            <div class="value text" id="uptime">—</div>
            <div class="hint"><span id="uptime-s">{{ $data['uptime_s'] ?? 'No disponible' }}</span> segundos</div>
        </div>
    </div>

    <h2>Recursos</h2>
    <div class="grid">
        <div class="card">
            <div class="label">Uso de CPU</div>
            <div class="value"><span id="cpu">{{ $data['cpu_pct'] ?? 'No disponible' }}</span><span class="unit" id="cpu-u">%</span></div>
            <div class="bar"><span id="cpu-bar"></span></div>
        </div>
        <div class="card">
            <div class="label">Memoria usada</div>
            <div class="value"><span id="memory">{{ $data['memory']['used_pct'] ?? 'No disponible' }}</span><span class="unit" id="memory-u">%</span></div>
            <div class="bar"><span id="memory-bar"></span></div>
            <div class="hint" id="memory-detail"></div>
        </div>
        <div class="card">
            <div class="label">Disco usado</div>
            <div class="value"><span id="disk">{{ $data['disk']['used_pct'] }}</span><span class="unit">%</span></div>
            <div class="bar"><span id="disk-bar"></span></div>
            <div class="hint" id="disk-detail"></div>
        </div>
        <div class="card">
            <div class="label">Temperatura de la CPU</div>
            <div class="value"><span id="temp">{{ $data['cpu_temp_c'] ?? 'No disponible' }}</span><span class="unit" id="temp-u">°C</span></div>
            <div class="hint">Solo disponible como administrador y si la placa la informa.</div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const inicial = @json($data);

    function nivel(p) { return p >= 85 ? 'bad' : (p >= 60 ? 'warn' : ''); }

    function setBarra(id, pct) {
        const el = document.getElementById(id);
        el.className = nivel(pct ?? 0);
        el.style.width = (pct ?? 0) + '%';
    }

    function setValor(id, valor, unidadId) {
        document.getElementById(id).textContent = valor ?? 'No disponible';
        if (unidadId) document.getElementById(unidadId).style.display = valor == null ? 'none' : '';
    }

    function duracion(s) {
        if (s == null) return 'No disponible';
        const d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60);
        return (d ? d + ' d ' : '') + (h || d ? h + ' h ' : '') + m + ' min';
    }

    function pintar(d) {
        document.getElementById('at').textContent = d.at;
        setValor('disk', d.disk.used_pct);
        setBarra('disk-bar', d.disk.used_pct);
        document.getElementById('disk-detail').textContent = d.disk.free_gb + ' GB libres de ' + d.disk.total_gb + ' GB';
        setValor('memory', d.memory?.used_pct, 'memory-u');
        setBarra('memory-bar', d.memory?.used_pct);
        document.getElementById('memory-detail').textContent = d.memory
            ? d.memory.available_mb + ' MB disponibles de ' + d.memory.total_mb + ' MB' : '';
        setValor('cpu', d.cpu_pct, 'cpu-u');
        setBarra('cpu-bar', d.cpu_pct);
        setValor('temp', d.cpu_temp_c, 'temp-u');
        document.getElementById('uptime').textContent = duracion(d.uptime_s);
        document.getElementById('uptime-s').textContent = d.uptime_s ?? 'No disponible';
    }

    let enVivo = false;   // true mientras el WebSocket está conectado

    function modo(texto, ok) {
        document.getElementById('live-mode').textContent = texto;
        document.getElementById('live').classList.toggle('off', !ok);
    }

    // Respaldo: si no hay WebSocket, se consulta la API cada 5 segundos (polling)
    async function actualizar() {
        if (enVivo) return;
        try {
            const res = await fetch('/api/metrics', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error(res.status);
            pintar(await res.json());
            modo('Actualiza cada 5 s (sin WebSocket)', true);
        } catch (e) {
            modo('Sin conexión', false);
        }
    }

    pintar(inicial);

    const rt = window.MonitorRealtime;
    if (rt) {
        rt.subscribe('server.metrics').bind('metrics.updated', (e) => pintar(e.data));
        const estado = (st) => {
            enVivo = st === 'connected';
            if (enVivo) modo('En vivo · WebSocket', true);
            else modo(st === 'connecting' ? 'Conectando…' : 'WebSocket caído, usando polling', false);
        };
        rt.onState(estado);
        estado(rt.state());
    } else {
        modo('Actualiza cada 5 s (sin WebSocket)', true);
    }
    setInterval(actualizar, 5000); // cada 5 segundos, solo si no hay WebSocket
</script>
@endpush
