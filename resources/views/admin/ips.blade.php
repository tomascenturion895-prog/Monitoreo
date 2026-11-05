@extends('layouts.app')

@section('title', 'IP bloqueadas')

@section('content')
    <h1>IP bloqueadas</h1>
    <p class="sub">Una IP bloqueada no puede abrir ninguna página del sitio.</p>

    @if (session('status')) <div class="flash ok">{{ session('status') }}</div> @endif
    @foreach ($errors->all() as $e) <div class="flash bad">{{ $e }}</div> @endforeach

    <div class="card">
        <form method="POST" action="/admin/ips" class="form-row">
            @csrf
            <div class="field"><label for="ip">IP</label><input id="ip" name="ip" value="{{ old('ip') }}" required placeholder="203.0.113.7"></div>
            <div class="field"><label for="minutes">Minutos (vacío = permanente)</label><input id="minutes" type="number" min="1" name="minutes" value="{{ old('minutes') }}"></div>
            <div class="field"><label for="reason">Motivo</label><input id="reason" name="reason" value="{{ old('reason') }}"></div>
            <button class="btn btn-primary" type="submit" style="margin-bottom:14px">Bloquear</button>
        </form>
    </div>

    <h2>Liberar bloqueo temporal automático</h2>
    <div class="card">
        <form method="POST" action="/admin/ips/liberar" class="form-row">
            @csrf
            <div class="field"><label for="ip2">IP</label><input id="ip2" name="ip" required></div>
            <button class="btn" type="submit" style="margin-bottom:14px">Liberar</button>
        </form>
    </div>

    <h2>Bloqueos manuales</h2>
    <div class="card table-wrap">
        <table>
            <thead><tr><th>IP</th><th>Motivo</th><th>Vence</th><th>Por</th><th></th></tr></thead>
            <tbody>
            @forelse ($ips as $ip)
                <tr>
                    <td>{{ $ip->ip_address }}</td>
                    <td>{{ $ip->reason ?? '—' }}</td>
                    <td>
                        @if (! $ip->expires_at) <span class="badge bad">Permanente</span>
                        @elseif ($ip->expires_at->isPast()) <span class="badge ok">Vencido</span>
                        @else {{ $ip->expires_at->format('Y-m-d H:i') }} @endif
                    </td>
                    <td>{{ $ip->creator?->email ?? '—' }}</td>
                    <td>
                        <form class="inline" method="POST" action="/admin/ips/{{ $ip->id }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm">Desbloquear</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">No hay IP bloqueadas</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
