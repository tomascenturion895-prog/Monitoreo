// Conexión WebSocket (Laravel Reverb, protocolo Pusher) compartida por todas las pantallas.
// - Detrás del proxy/tunnel (https o puerto del proxy): mismo origen que la página.
// - Acceso directo local (php artisan serve): se conecta directo al puerto de Reverb.
(function () {
    const meta = (n) => document.querySelector('meta[name="' + n + '"]')?.content;
    const key = meta('reverb-key');
    if (!window.Pusher || !key) { window.MonitorRealtime = null; return; }

    const https = location.protocol === 'https:';
    const viaProxy = https || location.port === meta('proxy-port');
    const port = viaProxy ? (Number(location.port) || (https ? 443 : 80)) : Number(meta('reverb-port'));

    const pusher = new Pusher(key, {
        cluster: 'mt1',
        wsHost: location.hostname,
        wsPort: port,
        wssPort: port,
        forceTLS: https,
        enabledTransports: ['ws', 'wss'],
        disableStats: true,
        channelAuthorization: {
            endpoint: '/broadcasting/auth',
            headers: { 'X-CSRF-TOKEN': meta('csrf-token'), 'Accept': 'application/json' },
        },
    });

    window.MonitorRealtime = {
        pusher,
        subscribe: (name) => pusher.subscribe('private-' + name),
        onState: (cb) => pusher.connection.bind('state_change', (s) => cb(s.current)),
        state: () => pusher.connection.state,
    };

    // Si el admin bloquea esta cuenta, se corta la sesión al instante
    const uid = meta('user-id');
    if (uid) {
        pusher.subscribe('private-user.' + uid).bind('account.blocked', () => {
            location.href = '/security-login';
        });
    }
})();
