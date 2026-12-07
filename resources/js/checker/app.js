// App del checador (CAP-01, CAP-02, CAP-05).
//
// Flujo: vincular el celular con el código del panel → escanear el QR del
// camión → elegir material y llenado → foto → registrar. Cada acarreo se
// guarda primero en el celular (IndexedDB) con un client_uuid y se envía
// cuando hay señal; el servidor ignora los reenvíos, así que nunca se duplica.

import { ApiError, importKey, pair, serverNow, setClockOffset, signed } from './api.js';
import { startScanner, stopScanner } from './scanner.js';
import { hauls, kv, persist } from './store.js';

const APP_VERSION = 'checador-web-1.1.0';

// Sentido del acarreo (CAP-01). Se recuerda el último elegido en este celular.
const DIRECTIONS = [['entry', 'Entrada'], ['exit', 'Salida']];
const DIRECTION_KEY = 'volkeo-checador-direction';

function savedDirection() {
    const value = localStorage.getItem(DIRECTION_KEY);

    return DIRECTIONS.some(([key]) => key === value) ? value : null;
}

function directionLabel(value) {
    return DIRECTIONS.find(([key]) => key === value)?.[1] ?? 'Sin sentido';
}
const FILLS = [25, 50, 75, 100];
const SYNC_EVERY_MS = 60_000;
const CONFIG_EVERY_MS = 15 * 60_000;
const KEEP_SENT_DAYS = 3;

const $ = (selector) => document.querySelector(selector);
const $$ = (selector) => [...document.querySelectorAll(selector)];

const state = {
    device: null, // { id, key: CryptoKey, name }
    config: null,
    truck: null, // camión del acarreo en captura
    qr: null,
    manualTruck: false,
    materialId: null,
    direction: null, // 'entry' | 'exit'; obligatorio para guardar
    fill: 100,
    photo: null,
    position: null,
    syncing: false,
    lastConfigAt: 0,
};

// ---------------------------------------------------------------- pantallas

function show(screen) {
    if (screen !== 'scan') {
        stopScanner();
    }

    $$('[data-screen]').forEach((section) => {
        section.hidden = section.dataset.screen !== screen;
    });
    window.scrollTo(0, 0);
}

function alertMessage(message) {
    const box = $('[data-alert]');
    box.textContent = message ?? '';
    box.hidden = !message;
}

function renderNetwork() {
    const online = navigator.onLine;
    $('[data-net-dot]').className = `inline-block size-3 rounded-full ${online ? 'bg-ok' : 'bg-danger'}`;
    $('[data-net-label]').textContent = online ? 'Con señal' : 'Sin señal';
}

function el(tag, className, text) {
    const node = document.createElement(tag);
    node.className = className;

    if (text !== undefined) {
        node.textContent = text;
    }

    return node;
}

function formatTime(iso) {
    return new Date(iso).toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
}

async function renderHome() {
    const config = state.config;
    $('[data-site-name]').textContent = config?.site?.name ?? 'Sin configuración: conéctate para descargarla';
    $('[data-checker-name]').textContent = [config?.device?.name, config?.device?.checker].filter(Boolean).join(' · ');

    const all = (await hauls.all()).reverse();
    const today = new Date().toDateString();
    const todays = all.filter((haul) => new Date(haul.createdAt).toDateString() === today);
    const pending = all.filter((haul) => haul.state === 'pending' || haul.photoState === 'pending').length;
    const errors = all.filter((haul) => haul.state === 'error').length;

    $('[data-today-count]').textContent = `(${todays.length})`;
    $('[data-queue-summary]').textContent = pending === 0 && errors === 0
        ? 'Todo enviado.'
        : [pending ? `${pending} por enviar` : null, errors ? `${errors} con error` : null].filter(Boolean).join(' · ');

    const list = $('[data-recent]');
    list.replaceChildren(...all.slice(0, 20).map((haul) => {
        const item = el('li', 'flex items-center justify-between gap-3 rounded-xl bg-white px-4 py-3 ring-1 ring-line');
        const left = el('div', 'min-w-0');
        left.append(
            el('p', 'truncate font-extrabold', `${haul.truckLabel} · ${haul.materialName}`),
            el('p', 'text-sm text-ink-soft', `${formatTime(haul.payload.occurred_at)} · ${directionLabel(haul.payload.direction)} · ${haul.payload.fill_percentage} %`),
        );

        if (haul.state === 'error') {
            left.append(el('p', 'text-sm font-semibold text-danger', haul.error));
        }

        const badge = {
            pending: ['Por enviar', 'bg-brand/20 text-brand-ink'],
            sent: haul.photoState === 'pending' ? ['Falta foto', 'bg-brand/20 text-brand-ink'] : ['Enviado', 'bg-ok/10 text-ok'],
            error: ['Error', 'bg-danger/10 text-danger'],
        }[haul.state];
        item.append(left, el('span', `shrink-0 rounded-full px-3 py-1 text-xs font-bold ${badge[1]}`, badge[0]));

        return item;
    }));
}

// ---------------------------------------------------------------- vinculación

async function onPair(event) {
    event.preventDefault();
    alertMessage(null);
    const button = event.target.querySelector('button');
    button.disabled = true;

    try {
        const { body } = await pair(event.target.code.value.trim(), APP_VERSION);
        const device = { id: body.device_id, name: body.name, key: await importKey(body.key) };
        await kv.set('device', device);
        state.device = device;
        await persist();
        await refreshConfig(true);
        show('home');
        await renderHome();
    } catch (error) {
        alertMessage(error instanceof ApiError ? error.message : 'Sin conexión. La vinculación necesita señal.');
    } finally {
        button.disabled = false;
    }
}

async function forgetDevice(message) {
    await kv.delete('device');
    state.device = null;
    show('pair');
    alertMessage(message);
}

// ---------------------------------------------------------------- configuración

async function refreshConfig(force = false) {
    if (!state.device || !navigator.onLine || (!force && Date.now() - state.lastConfigAt < CONFIG_EVERY_MS)) {
        return;
    }

    try {
        const { body } = await signed(state.device, 'GET', '/api/device/v1/config');
        setClockOffset(Date.parse(body.server_time) - Date.now());
        state.config = body;
        state.lastConfigAt = Date.now();
        await kv.set('config', body);
    } catch (error) {
        await handleAuthError(error);
    }
}

async function handleAuthError(error) {
    if (error instanceof ApiError && error.status === 401 && /revocado|vinculado/i.test(error.message)) {
        await forgetDevice('Este celular fue dado de baja en el panel. Vincúlalo con un código nuevo. Los acarreos guardados se enviarán después.');

        return true;
    }

    return false;
}

// ---------------------------------------------------------------- captura

/**
 * QR "VK1.<cliente>.<camión>.<versión>.<firma>". Sin señal no se puede
 * comprobar la firma; aquí solo se busca el camión y el servidor lo valida.
 */
function truckFromQr(text) {
    const parts = text.trim().split('.');

    if (parts.length !== 5 || parts[0] !== 'VK1') {
        return { error: 'Ese QR no es de un camión de Volkeo.' };
    }

    if (Number(parts[1]) !== state.config?.tenant?.id) {
        return { error: 'Ese camión es de otra empresa.' };
    }

    const truck = state.config.trucks.find((candidate) => candidate.id === Number(parts[2]));

    if (!truck) {
        return { error: 'Camión inactivo o desconocido. Actualiza los catálogos con señal.' };
    }

    if (truck.qr_version !== Number(parts[3])) {
        return { error: `El QR del camión ${truck.economic_number} fue reemplazado. Usa el QR nuevo.` };
    }

    return { truck };
}

async function beginScan() {
    alertMessage(null);

    if (!state.config) {
        alertMessage('Falta descargar camiones y materiales. Conéctate a internet una vez.');

        return;
    }

    show('scan');
    $('[data-scan-hint]').textContent = 'Buscando QR…';

    try {
        await startScanner($('[data-video]'), (text) => {
            const { truck, error } = truckFromQr(text);

            if (error) {
                show('home');
                alertMessage(error);

                return;
            }

            beginCapture(truck, text.trim(), false);
        });
    } catch {
        show('home');
        alertMessage('No se pudo abrir la cámara. Revisa el permiso de cámara o elige el camión de la lista.');
    }
}

function showTruckList() {
    if (!state.config) {
        alertMessage('Falta descargar camiones y materiales. Conéctate a internet una vez.');

        return;
    }

    show('trucks');
    $('[data-truck-filter]').value = '';
    renderTruckList('');
}

function renderTruckList(filter) {
    const needle = filter.trim().toUpperCase();
    const trucks = state.config.trucks
        .filter((truck) => !needle || truck.economic_number.includes(needle) || truck.plate.includes(needle))
        .slice(0, 50);

    $('[data-truck-list]').replaceChildren(...trucks.map((truck) => {
        const button = el('button', 'flex w-full items-center justify-between rounded-xl bg-white px-4 py-4 text-left ring-1 ring-line active:bg-brand/20');
        button.type = 'button';
        button.append(el('span', 'text-xl font-extrabold', truck.economic_number), el('span', 'text-sm text-ink-soft', `${truck.plate} · ${truck.capacity} m³`));
        button.addEventListener('click', () => beginCapture(truck, null, true));

        return el('li', '').appendChild(button).parentNode;
    }));
}

function beginCapture(truck, qr, manual) {
    Object.assign(state, {
        truck, qr, manualTruck: manual, photo: null, position: null, fill: 100,
        direction: savedDirection(),
        materialId: truck.material_id ?? state.config.materials[0]?.id ?? null,
    });

    $('[data-truck-number]').textContent = truck.economic_number;
    $('[data-truck-detail]').textContent = [truck.plate, truck.carrier, `${truck.capacity} m³`].filter(Boolean).join(' · ');
    const warning = $('[data-truck-warning]');
    warning.hidden = !manual;
    warning.textContent = manual ? 'Elegido a mano: el acarreo quedará marcado para revisión.' : '';

    renderChoices();

    const routes = state.config.routes ?? [];
    const routeSelect = $('[data-route]');
    routeSelect.replaceChildren(el('option', '', 'Sin ruta'), ...routes.map((route) => {
        const option = el('option', '', route.label);
        option.value = route.id;

        return option;
    }));
    routeSelect.value = routes.length === 1 ? String(routes[0].id) : '';
    $('[data-route-field]').hidden = routes.length === 0;

    $('[data-photo]').value = '';
    $('[data-photo-preview]').hidden = true;
    $('[data-photo-label]').textContent = 'Tomar foto';
    locate();
    show('capture');
}

function choiceButton(label, selected, onClick) {
    const button = el('button', `rounded-xl px-3 py-4 text-lg font-extrabold ring-2 ${selected ? 'bg-ink text-brand ring-ink' : 'bg-white text-ink ring-line'}`, label);
    button.type = 'button';
    button.setAttribute('aria-pressed', String(selected));
    button.addEventListener('click', onClick);

    return button;
}

function renderChoices() {
    $('[data-directions]').replaceChildren(...DIRECTIONS.map(([value, label]) => choiceButton(
        label,
        value === state.direction,
        () => { state.direction = value; renderChoices(); },
    )));
    $('[data-materials]').replaceChildren(...state.config.materials.map((material) => choiceButton(
        material.name,
        material.id === state.materialId,
        () => { state.materialId = material.id; renderChoices(); },
    )));
    $('[data-fills]').replaceChildren(...FILLS.map((fill) => choiceButton(
        `${fill} %`,
        fill === state.fill,
        () => { state.fill = fill; renderChoices(); },
    )));
}

function locate() {
    const label = $('[data-location]');

    if (!navigator.geolocation) {
        label.textContent = 'Este celular no da ubicación.';

        return;
    }

    label.textContent = 'Obteniendo ubicación…';
    navigator.geolocation.getCurrentPosition(
        (position) => {
            state.position = position.coords;
            label.textContent = `Ubicación lista (±${Math.round(position.coords.accuracy)} m).`;
        },
        () => {
            label.textContent = 'Sin ubicación: el acarreo se marcará para revisión. Revisa el permiso de ubicación.';
        },
        { enableHighAccuracy: true, timeout: 10_000, maximumAge: 30_000 },
    );
}

/**
 * Reduce la foto a 1280 px y JPEG para que suba rápido con poca señal.
 */
async function compressPhoto(file) {
    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, 1280 / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close?.();

    return new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.75));
}

async function onPhoto(event) {
    const file = event.target.files?.[0];

    if (!file) {
        return;
    }

    state.photo = await compressPhoto(file);
    const preview = $('[data-photo-preview]');
    preview.src = URL.createObjectURL(state.photo);
    preview.hidden = false;
    $('[data-photo-label]').textContent = 'Cambiar foto';
}

function newUuid() {
    if (crypto.randomUUID) {
        return crypto.randomUUID();
    }

    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hexText = [...bytes].map((byte) => byte.toString(16).padStart(2, '0')).join('');

    return `${hexText.slice(0, 8)}-${hexText.slice(8, 12)}-${hexText.slice(12, 16)}-${hexText.slice(16, 20)}-${hexText.slice(20)}`;
}

async function onCapture(event) {
    event.preventDefault();
    alertMessage(null);

    if (!state.direction) {
        alertMessage('Elige si es entrada o salida.');

        return;
    }

    if (!state.materialId) {
        alertMessage('Elige el material.');

        return;
    }

    if (!state.photo) {
        alertMessage('Falta la foto del camión.');

        return;
    }

    const material = state.config.materials.find((candidate) => candidate.id === state.materialId);
    const routeValue = $('[data-route]').value;
    const payload = {
        client_uuid: newUuid(),
        occurred_at: serverNow().toISOString(),
        qr: state.manualTruck ? null : state.qr,
        truck_id: state.manualTruck ? state.truck.id : null,
        material_id: state.materialId,
        direction: state.direction,
        fill_percentage: state.fill,
        route_id: routeValue ? Number(routeValue) : null,
        latitude: state.position?.latitude ?? null,
        longitude: state.position?.longitude ?? null,
        accuracy: state.position ? Math.round(state.position.accuracy) : null,
    };

    await hauls.put({
        client_uuid: payload.client_uuid,
        payload,
        photo: state.photo,
        state: 'pending',
        photoState: 'pending',
        error: null,
        createdAt: Date.now(),
        truckLabel: state.truck.economic_number,
        materialName: material?.name ?? '',
    });

    localStorage.setItem(DIRECTION_KEY, state.direction);

    const estimate = (Number(state.truck.capacity) * state.fill / 100).toFixed(2);
    $('[data-done-detail]').textContent = `${state.truck.economic_number} · ${directionLabel(state.direction)} · ${material?.name ?? ''} · ${estimate} m³`;
    navigator.vibrate?.([60, 40, 60]);
    show('done');
    sync();
}

// ---------------------------------------------------------------- envío

async function sync() {
    if (state.syncing || !state.device || !navigator.onLine) {
        return;
    }

    state.syncing = true;

    try {
        const all = await hauls.all();
        const pending = all.filter((haul) => haul.state === 'pending');

        for (let start = 0; start < pending.length; start += 50) {
            const batch = pending.slice(start, start + 50);
            const { body } = await signed(state.device, 'POST', '/api/device/v1/hauls', { hauls: batch.map((haul) => haul.payload) });

            for (const [index, result] of body.results.entries()) {
                const haul = batch[index];

                if (result.status === 'invalid') {
                    haul.state = 'error';
                    haul.photoState = 'none';
                    haul.photo = null;
                    haul.error = Object.values(result.errors ?? {}).flat()[0] ?? 'Datos inválidos.';
                } else {
                    haul.state = 'sent';
                    haul.serverId = result.id;
                }

                await hauls.put(haul);
            }
        }

        for (const haul of await hauls.all()) {
            if (haul.state !== 'sent' || haul.photoState !== 'pending' || !haul.photo) {
                continue;
            }

            try {
                await signed(state.device, 'POST', `/api/device/v1/hauls/${haul.client_uuid}/photo`, haul.photo);
                haul.photoState = 'sent';
                haul.photo = null;
            } catch (error) {
                if (!(error instanceof ApiError) || error.status !== 422) {
                    throw error;
                }

                haul.photoState = 'none';
                haul.photo = null;
            }

            await hauls.put(haul);
        }

        await prune();
        await signed(state.device, 'POST', '/api/device/v1/heartbeat', { app_version: APP_VERSION, pending: 0 }).catch(() => {});
    } catch (error) {
        if (!(await handleAuthError(error)) && error instanceof ApiError && error.status >= 400 && error.status < 500) {
            alertMessage(`No se pudo enviar: ${error.message}`);
        }
        // Sin red o error del servidor: se reintenta en el siguiente ciclo.
    } finally {
        state.syncing = false;

        if (!$('[data-screen="home"]').hidden) {
            await renderHome();
        }
    }
}

async function prune() {
    const limit = Date.now() - KEEP_SENT_DAYS * 86_400_000;

    for (const haul of await hauls.all()) {
        if (haul.state === 'sent' && haul.photoState !== 'pending' && haul.createdAt < limit) {
            await hauls.delete(haul.client_uuid);
        }
    }
}

// ---------------------------------------------------------------- arranque

/**
 * En la primera visita el service worker todavía no intercepta nada: guarda
 * aquí los archivos que ya se cargaron (y el lector jsQR, que en iPhone se
 * usa en lugar del lector nativo) para que la app abra sin señal.
 * CACHE_NAME debe ser igual a VERSION en sw.js.
 */
async function cacheForOffline() {
    const CACHE_NAME = 'volkeo-checador-v2';

    if (!('caches' in window) || !navigator.onLine) {
        return;
    }

    if (!('BarcodeDetector' in window)) {
        await import('jsqr').catch(() => {});
    }

    const urls = performance.getEntriesByType('resource')
        .map((entry) => entry.name)
        .filter((url) => {
            const { origin, pathname } = new URL(url);

            return origin === location.origin && (pathname.startsWith('/build/') || pathname.startsWith('/pwa/'));
        });
    const cache = await caches.open(CACHE_NAME);
    await Promise.all([...new Set([...urls, '/checador', '/pwa/manifest.webmanifest', '/pwa/icon-192.png'])]
        .map((url) => cache.add(url).catch(() => {})));
}

async function goHome() {
    alertMessage(null);
    show('home');
    await renderHome();
}

async function boot() {
    renderNetwork();
    window.addEventListener('online', () => { renderNetwork(); refreshConfig(true).then(sync); });
    window.addEventListener('offline', renderNetwork);

    $('[data-pair-form]').addEventListener('submit', onPair);
    $('[data-capture-form]').addEventListener('submit', onCapture);
    $('[data-photo]').addEventListener('change', onPhoto);
    $('[data-truck-filter]').addEventListener('input', (event) => renderTruckList(event.target.value));
    document.addEventListener('click', (event) => {
        const action = event.target.closest('[data-action]')?.dataset.action;
        const actions = {
            scan: beginScan,
            'pick-truck': showTruckList,
            home: goHome,
            sync: () => sync(),
            'refresh-config': () => refreshConfig(true).then(renderHome),
        };
        actions[action]?.();
    });

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/checador/sw.js', { scope: '/checador' })
            .then(() => cacheForOffline())
            .catch(() => {});
    }

    state.device = (await kv.get('device')) ?? null;
    state.config = (await kv.get('config')) ?? null;

    if (!state.device) {
        show('pair');

        return;
    }

    await goHome();
    await refreshConfig(true);
    await renderHome();
    sync();
    setInterval(() => { refreshConfig(); sync(); }, SYNC_EVERY_MS);
}

boot();
