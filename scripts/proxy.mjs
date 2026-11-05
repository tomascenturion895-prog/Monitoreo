// Proxy local sin dependencias: une la web (php artisan serve) y los WebSockets (Reverb)
// en UN solo puerto, para exponerlo con un único tunnel.
//   /app/*  -> Reverb (WebSocket)      todo lo demás -> Laravel
// También fija la IP real del cliente: Cloudflare manda "CF-Connecting-IP" (no falsificable);
// se copia a X-Forwarded-For y se descartan las cabeceras que el cliente pudiera haber enviado.
import http from 'node:http';
import net from 'node:net';

const PORT = Number(process.env.PROXY_PORT || 8000);
const WEB = { host: '127.0.0.1', port: Number(process.env.WEB_PORT || 8010) };
const WS = { host: '127.0.0.1', port: Number(process.env.WS_PORT || 8080) };

function limpiar(req) {
    const h = { ...req.headers };
    h['x-forwarded-for'] = req.headers['cf-connecting-ip'] || req.socket.remoteAddress;
    h['x-forwarded-proto'] = req.headers['x-forwarded-proto'] || 'http';
    delete h['x-forwarded-host'];
    delete h['x-forwarded-port'];
    delete h['forwarded'];
    return h;
}

const server = http.createServer((req, res) => {
    const up = http.request(
        { ...WEB, method: req.method, path: req.url, headers: limpiar(req) },
        (r) => { res.writeHead(r.statusCode, r.headers); r.pipe(res); }
    );
    up.on('error', () => { res.writeHead(502); res.end('Laravel no responde (¿php artisan serve está encendido?)'); });
    req.pipe(up);
});

server.on('upgrade', (req, socket, head) => {
    if (!req.url.startsWith('/app/')) { socket.destroy(); return; }
    const up = net.connect(WS.port, WS.host, () => {
        let raw = `${req.method} ${req.url} HTTP/${req.httpVersion}\r\n`;
        for (let i = 0; i < req.rawHeaders.length; i += 2) raw += `${req.rawHeaders[i]}: ${req.rawHeaders[i + 1]}\r\n`;
        up.write(raw + '\r\n');
        if (head && head.length) up.write(head);
        socket.pipe(up).pipe(socket);
    });
    up.on('error', () => socket.destroy());
    socket.on('error', () => up.destroy());
});

server.listen(PORT, '127.0.0.1', () => {
    console.log(`Proxy en http://127.0.0.1:${PORT}  (web -> ${WEB.port}, WebSockets -> ${WS.port})`);
});
