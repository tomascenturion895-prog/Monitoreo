@extends('layouts.app')

@section('title', 'Usuarios')

@section('content')
    <h1>Usuarios</h1>
    <p class="sub">Solo vos podés crear cuentas: no hay registro público.</p>

    @if (session('status')) <div class="flash ok">{{ session('status') }}</div> @endif
    @foreach ($errors->all() as $e) <div class="flash bad">{{ $e }}</div> @endforeach

    <div class="card">
        <form method="POST" action="/admin/usuarios" class="form-row">
            @csrf
            <div class="field"><label for="name">Nombre</label><input id="name" name="name" value="{{ old('name') }}" required></div>
            <div class="field"><label for="email">Correo</label><input id="email" type="email" name="email" value="{{ old('email') }}" required></div>
            <div class="field"><label for="password">Contraseña (mín. 10)</label><input id="password" type="text" name="password" minlength="10" required autocomplete="off"></div>
            <button class="btn btn-primary" type="submit" style="margin-bottom:14px">Crear usuario</button>
        </form>
    </div>

    <h2>Cuentas</h2>
    <div class="card table-wrap">
        <table>
            <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td>{{ $u->name }}</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->isAdmin() ? 'Administrador' : 'Usuario' }}</td>
                    <td><span class="badge {{ $u->isBlocked() ? 'bad' : 'ok' }}">{{ $u->isBlocked() ? 'Bloqueado' : 'Activo' }}</span></td>
                    <td>
                        @if (! $u->isAdmin())
                            <form class="inline" method="POST" action="/admin/usuarios/{{ $u->id }}/{{ $u->isBlocked() ? 'desbloquear' : 'bloquear' }}">
                                @csrf
                                <button class="btn btn-sm {{ $u->isBlocked() ? '' : 'btn-danger' }}">{{ $u->isBlocked() ? 'Desbloquear' : 'Bloquear' }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
