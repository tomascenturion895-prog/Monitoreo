<?php

return [
    // Emails con permiso de administrador (Gate viewSecurityDashboard, usuarios e IP)
    'admins' => array_filter(array_map('trim', explode(',', env('SECURITY_ADMINS', 'admin@monitor.test')))),

    // Puerto del proxy local (scripts/proxy.mjs) que une web + WebSockets detrás del tunnel
    'proxy_port' => (int) env('PROXY_PORT', 8100),
];
