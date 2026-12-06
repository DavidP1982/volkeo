// Cliente de la API de dispositivos (docs/dispositivos.md).
//
// Firma cada petición con HMAC-SHA256: X-Timestamp, X-Device-Id y
// X-Signature = hex(HMAC(llave, ts \n MÉTODO \n ruta \n sha256(cuerpo))).
// La hora se corrige con la cabecera Date del servidor, así un celular con
// el reloj adelantado o atrasado sigue funcionando.

const encoder = new TextEncoder();
let clockOffsetMs = 0;

export class ApiError extends Error {
    constructor(status, body) {
        super(body?.message ?? `Error ${status}`);
        this.status = status;
        this.body = body;
    }
}

function hex(buffer) {
    return [...new Uint8Array(buffer)].map((byte) => byte.toString(16).padStart(2, '0')).join('');
}

export function setClockOffset(ms) {
    clockOffsetMs = ms;
}

export function serverNow() {
    return new Date(Date.now() + clockOffsetMs);
}

function learnClock(response) {
    const date = response.headers.get('Date');

    if (date) {
        const server = Date.parse(date);

        if (!Number.isNaN(server)) {
            clockOffsetMs = server - Date.now();
        }
    }
}

/**
 * Convierte la llave recibida al vincular en una CryptoKey que no se puede
 * volver a leer desde JavaScript; solo sirve para firmar.
 */
export function importKey(key) {
    return crypto.subtle.importKey('raw', encoder.encode(key), { name: 'HMAC', hash: 'SHA-256' }, false, ['sign']);
}

async function parse(response) {
    learnClock(response);
    const body = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new ApiError(response.status, body);
    }

    return { status: response.status, body };
}

/**
 * POST /api/device/v1/pair: no lleva firma; el código es la credencial.
 */
export async function pair(code, appVersion) {
    const response = await fetch('/api/device/v1/pair', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ code, app_version: appVersion }),
    });

    return parse(response);
}

/**
 * Petición firmada. $body puede ser un objeto (va como JSON) o un Blob (va tal cual).
 */
export async function signed(device, method, path, body = null, retried = false) {
    let bytes = new Uint8Array();
    let contentType = 'application/json';

    if (body instanceof Blob) {
        bytes = new Uint8Array(await body.arrayBuffer());
        contentType = body.type || 'image/jpeg';
    } else if (body !== null) {
        bytes = encoder.encode(JSON.stringify(body));
    }

    const ts = String(Math.floor(serverNow().getTime() / 1000));
    const canonical = [ts, method, path, hex(await crypto.subtle.digest('SHA-256', bytes))].join('\n');
    const signature = hex(await crypto.subtle.sign('HMAC', device.key, encoder.encode(canonical)));

    const response = await fetch(path, {
        method,
        headers: {
            'Content-Type': contentType,
            Accept: 'application/json',
            'X-Device-Id': device.id,
            'X-Timestamp': ts,
            'X-Signature': signature,
        },
        body: method === 'GET' ? undefined : bytes,
    });

    try {
        return await parse(response);
    } catch (error) {
        // Reloj desfasado: parse() ya aprendió la hora del servidor; reintenta una vez.
        if (!retried && error instanceof ApiError && error.status === 401 && /hora/i.test(error.message)) {
            return signed(device, method, path, body, true);
        }

        throw error;
    }
}
