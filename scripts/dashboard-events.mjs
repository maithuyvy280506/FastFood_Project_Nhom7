import { watch } from 'node:fs';
import { createServer } from 'node:http';
import { basename, dirname, resolve } from 'node:path';

const appUrl = new URL(process.env.APP_URL || 'http://localhost:8000');
const authUrl = new URL(
    process.env.DASHBOARD_EVENTS_AUTH_URL || '/admin/dashboard/events-auth',
    appUrl
);
if (!process.env.DASHBOARD_EVENTS_AUTH_URL) {
    authUrl.hostname = '127.0.0.1';
}

const port = Number(process.env.DASHBOARD_EVENTS_PORT || 8081);
const signalFile = resolve(process.env.DASHBOARD_SIGNAL_FILE || 'storage/app/private/dashboard-order-change');
const clients = new Set();

function allowedOrigin(request) {
    try {
        const origin = new URL(request.headers.origin);
        const { hostname } = new URL('http://' + request.headers.host);

        if (origin.hostname === hostname && origin.protocol === appUrl.protocol && origin.port === appUrl.port) {
            return origin.origin;
        }
    } catch {
        return null;
    }

    return null;
}

const server = createServer(async (request, response) => {
    if (request.method !== 'GET' || request.url !== '/dashboard-events') {
        response.writeHead(404).end();
        return;
    }

    const origin = allowedOrigin(request);
    if (!origin || !request.headers.cookie) {
        response.writeHead(403).end();
        return;
    }

    response.setHeader('Access-Control-Allow-Origin', origin);
    response.setHeader('Access-Control-Allow-Credentials', 'true');
    response.setHeader('Vary', 'Origin');

    try {
        const authorization = await fetch(authUrl, {
            headers: { Cookie: request.headers.cookie, Accept: 'application/json' },
            redirect: 'manual',
            signal: AbortSignal.timeout(3000)
        });
        await authorization.body?.cancel();

        if (authorization.status !== 204) {
            response.writeHead(403).end();
            return;
        }
    } catch {
        response.writeHead(503).end();
        return;
    }

    if (response.destroyed) return;

    response.writeHead(200, {
        'Content-Type': 'text/event-stream; charset=utf-8',
        'Cache-Control': 'no-cache, no-transform',
        'X-Accel-Buffering': 'no'
    });
    response.write(': connected\n\n');
    clients.add(response);
    response.on('close', () => clients.delete(response));
});

let notificationTimer;
watch(dirname(signalFile), (event, filename) => {
    if (filename !== null && filename !== basename(signalFile)) return;

    clearTimeout(notificationTimer);
    notificationTimer = setTimeout(() => {
        for (const client of clients) {
            client.write('event: order-changed\ndata: {}\n\n');
        }
    }, 20);
});

setInterval(() => {
    for (const client of clients) {
        client.write(': keep-alive\n\n');
    }
}, 30000).unref();

server.listen(port, '0.0.0.0', () => {
    console.log('Dashboard events listening on port ' + port);
});
