# Enciende todo para que otras personas entren por internet con Cloudflare Tunnel.
# Uso (desde la terminal de Laragon):   .\iniciar-publico.ps1        (con tunnel)
#                                       .\iniciar-publico.ps1 -SinTunel   (solo local)
param([switch]$SinTunel)
$ErrorActionPreference = 'Stop'

foreach ($c in 'php', 'node') {
    if (-not (Get-Command $c -ErrorAction SilentlyContinue)) { throw "No se encontró '$c'. Abrí la terminal de Laragon." }
}
# cloudflared: en el PATH o como cloudflared.exe dentro de la carpeta del proyecto
$cf = $null
if (Test-Path "$PSScriptRoot\cloudflared.exe") { $cf = "& '$PSScriptRoot\cloudflared.exe'" }
elseif (Get-Command cloudflared -ErrorAction SilentlyContinue) { $cf = 'cloudflared' }
if (-not $SinTunel -and -not $cf) {
    throw "Falta cloudflared. Instalalo con winget (Cloudflare.cloudflared) o copiá cloudflared.exe a la carpeta del proyecto."
}
if (-not (Test-Path "$PSScriptRoot\vendor\laravel\reverb")) {
    throw "Falta Reverb. Ejecutá primero:  composer require laravel/reverb"
}

# Modo público: sin mensajes de error detallados
$env:APP_DEBUG  = 'false'
$env:PROXY_PORT = '8100'; $env:WEB_PORT = '8010'; $env:WS_PORT = '8080'

# Si un puerto ya está ocupado (otra app, o ventanas viejas de este mismo script), no se arranca
foreach ($p in 8100, 8010, 8080) {
    if (Get-NetTCPConnection -LocalPort $p -State Listen -ErrorAction SilentlyContinue) {
        throw "El puerto $p ya está en uso. Cerrá las ventanas anteriores o la app que lo usa (netstat -ano | findstr :$p)."
    }
}

function Nueva([string]$titulo, [string]$cmd) {
    Start-Process powershell -WorkingDirectory $PSScriptRoot `
        -ArgumentList '-NoExit', '-Command', "`$Host.UI.RawUI.WindowTitle='$titulo'; $cmd" | Out-Null
}

Nueva 'Web (artisan serve)'  'php artisan serve --host=127.0.0.1 --port=8010'
Nueva 'WebSockets (Reverb)'  'php artisan reverb:start --host=127.0.0.1 --port=8080'
Nueva 'Metricas en vivo'     'php artisan metrics:broadcast --interval=3'
Nueva 'Proxy local'          'node scripts/proxy.mjs'
if (-not $SinTunel) {
    Nueva 'Cloudflare Tunnel' "$cf tunnel --url http://127.0.0.1:8100"
}

Write-Host ''
Write-Host 'Listo. Se abrieron varias ventanas (no las cierres mientras lo uses).' -ForegroundColor Green
Write-Host "Local:   http://127.0.0.1:8100/security-login"
if (-not $SinTunel) {
    Write-Host 'Público: buscá en la ventana "Cloudflare Tunnel" la URL https://xxxx.trycloudflare.com' -ForegroundColor Yellow
    Write-Host '         Esa URL cambia cada vez que reiniciás el tunnel.'
}
