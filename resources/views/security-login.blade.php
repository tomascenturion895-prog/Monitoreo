@extends('layouts.app')

@section('title', 'Ingresar')

@section('styles')
    .login-wrap { min-height: 60vh; display: grid; place-items: center; }
    .login { width: 100%; max-width: 380px; }
    .login h1 { font-size: 22px; }
    .field { display: grid; gap: 6px; margin-bottom: 14px; }
    .field label { font-size: 13px; font-weight: 600; }
    .field input { font: inherit; padding: 10px 12px; border-radius: 8px; border: 1px solid var(--border);
                   background: var(--bg); color: var(--text); }
    .field input:focus { outline: 2px solid var(--brand); outline-offset: 1px; }
    .alert { background: var(--bad-soft); color: var(--bad); padding: 10px 12px; border-radius: 8px;
             font-size: 14px; margin-bottom: 14px; }
    .login .btn { width: 100%; padding: 10px; }
@endsection

@section('content')
    <div class="login-wrap">
        <div class="card login">
            <h1>Ingresar</h1>
            <p class="sub">Acceso al panel de seguridad.</p>

            @error('email') <div class="alert" role="alert">{{ $message }}</div> @enderror

            <form method="POST" action="/security-login">
                @csrf
                <div class="field">
                    <label for="email">Correo</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Contraseña</label>
                    <input id="password" type="password" name="password" autocomplete="current-password" required>
                </div>
                <button class="btn btn-primary" type="submit">Ingresar</button>
            </form>
        </div>
    </div>
@endsection
