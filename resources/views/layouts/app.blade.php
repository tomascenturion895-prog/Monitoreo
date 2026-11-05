<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @auth
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="reverb-key" content="{{ config('broadcasting.connections.reverb.key') }}">
    <meta name="reverb-port" content="{{ config('reverb.servers.reverb.port') }}">
    <meta name="proxy-port" content="{{ config('security.proxy_port') }}">
    <meta name="user-id" content="{{ auth()->id() }}">
    @endauth
    <title>@yield('title', 'Monitor') · Monitor del servidor</title>
    <style>
        :root {
            --bg: #f3f5f9; --surface: #ffffff; --text: #1b2433; --muted: #667085;
            --border: #e4e8f0; --brand: #2563eb; --brand-soft: #e8efff;
            --ok: #16a34a; --ok-soft: #e7f7ec; --warn: #d97706; --warn-soft: #fff4e0;
            --bad: #dc2626; --bad-soft: #fdeaea; --track: #e9edf4;
            --shadow: 0 1px 2px rgba(16,24,40,.06), 0 4px 14px rgba(16,24,40,.05);
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0e1320; --surface: #171e2e; --text: #e8ecf5; --muted: #93a0b8;
                --border: #26304a; --brand: #6d9bff; --brand-soft: #1c2a4d;
                --ok: #4ade80; --ok-soft: #12301f; --warn: #fbbf24; --warn-soft: #3a2c0c;
                --bad: #f87171; --bad-soft: #3d1818; --track: #26304a;
                --shadow: 0 1px 2px rgba(0,0,0,.4);
            }
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
               background: var(--bg); color: var(--text); line-height: 1.5; }
        a { color: var(--brand); text-decoration: none; }
        .topbar { background: var(--surface); border-bottom: 1px solid var(--border); }
        .topbar-inner { max-width: 1100px; margin: 0 auto; padding: 12px 20px;
                        display: flex; align-items: center; gap: 24px; flex-wrap: wrap; }
        .brand { font-weight: 700; display: flex; align-items: center; gap: 10px; color: var(--text); }
        .brand-logo { width: 28px; height: 28px; border-radius: 8px; background: var(--brand);
                      display: grid; place-items: center; color: #fff; font-size: 15px; }
        nav { display: flex; gap: 4px; flex: 1; }
        nav a { padding: 6px 12px; border-radius: 8px; color: var(--muted); font-weight: 500; }
        nav a:hover { background: var(--brand-soft); color: var(--brand); }
        nav a.active { background: var(--brand-soft); color: var(--brand); }
        main { max-width: 1100px; margin: 0 auto; padding: 28px 20px 48px; }
        h1 { font-size: 26px; margin: 0 0 4px; }
        h2 { font-size: 17px; margin: 32px 0 12px; }
        .sub { color: var(--muted); margin: 0 0 24px; }
        .card { background: var(--surface); border: 1px solid var(--border);
                border-radius: 14px; padding: 18px; box-shadow: var(--shadow); }
        .btn { font: inherit; cursor: pointer; border: 1px solid var(--border); background: var(--surface);
               color: var(--text); padding: 7px 14px; border-radius: 8px; font-weight: 500; }
        .btn:hover { background: var(--brand-soft); border-color: var(--brand); color: var(--brand); }
        .btn-primary { background: var(--brand); border-color: var(--brand); color: #fff; }
        .btn-primary:hover { filter: brightness(1.08); background: var(--brand); color: #fff; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px;
                 font-weight: 600; }
        .badge.ok { background: var(--ok-soft); color: var(--ok); }
        .badge.warn { background: var(--warn-soft); color: var(--warn); }
        .badge.bad { background: var(--bad-soft); color: var(--bad); }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 12px; text-transform: uppercase; letter-spacing: .04em;
             color: var(--muted); font-weight: 600; }
        th, td { padding: 10px 14px; border-bottom: 1px solid var(--border); }
        tr:last-child td { border-bottom: 0; }
        .empty { color: var(--muted); text-align: center; padding: 18px; }
        .inline { display: inline; margin: 0; }
        .form-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; }
        .form-row .field { margin: 0; flex: 1; min-width: 160px; }
        .field { display: grid; gap: 6px; margin-bottom: 14px; }
        .field label { font-size: 13px; font-weight: 600; }
        .field input { font: inherit; padding: 9px 12px; border-radius: 8px; border: 1px solid var(--border);
                       background: var(--bg); color: var(--text); }
        .field input:focus { outline: 2px solid var(--brand); outline-offset: 1px; }
        .flash { padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .flash.ok { background: var(--ok-soft); color: var(--ok); }
        .flash.bad { background: var(--bad-soft); color: var(--bad); }
        .btn-danger { color: var(--bad); border-color: var(--bad); }
        .btn-danger:hover { background: var(--bad-soft); color: var(--bad); border-color: var(--bad); }
        .btn-sm { padding: 3px 10px; font-size: 13px; }
        @yield('styles')
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="/monitoreo"><span class="brand-logo">▣</span> Monitor del servidor</a>
            <nav>
                @auth
                    <a href="/monitoreo" class="{{ request()->is('monitoreo', 'servidor') ? 'active' : '' }}">Monitoreo</a>
                @endauth
                @can('viewSecurityDashboard')
                    <a href="/security-dashboard" class="{{ request()->is('security-dashboard') ? 'active' : '' }}">Seguridad</a>
                    <a href="/admin/usuarios" class="{{ request()->is('admin/usuarios') ? 'active' : '' }}">Usuarios</a>
                    <a href="/admin/ips" class="{{ request()->is('admin/ips') ? 'active' : '' }}">IP bloqueadas</a>
                @endcan
            </nav>
            @auth
                <form class="inline" method="POST" action="/security-logout">
                    @csrf
                    <button class="btn" type="submit">Cerrar sesión</button>
                </form>
            @endauth
        </div>
    </header>
    <main>
        @yield('content')
    </main>
    @auth
    <script src="/js/pusher.min.js"></script>
    <script src="/js/realtime.js"></script>
    @endauth
    @stack('scripts')
</body>
</html>
