{{--
    App del checador (CAP-01, CAP-02). Una sola página que funciona sin señal:
    los textos y pantallas viven aquí; los datos llegan por la API de
    dispositivos (resources/js/checker/app.js). Botones grandes, alto
    contraste y uso con una mano.
--}}
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#22252a">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    <title>Checador · Volkeo</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="manifest" href="/pwa/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/pwa/icon-192.png">
    @vite(['resources/css/app.css', 'resources/js/checker/app.js'])
</head>
<body class="min-h-dvh bg-surface font-sans text-ink antialiased">
    <header class="sticky top-0 z-10 bg-ink text-white">
        <div class="mx-auto flex max-w-md items-center justify-between gap-3 px-4 py-3">
            <x-logo dark class="text-xl" />
            <p class="flex items-center gap-2 text-sm font-semibold" aria-live="polite">
                <span data-net-dot class="inline-block size-3 rounded-full bg-steel-light"></span>
                <span data-net-label>…</span>
            </p>
        </div>
        <div class="h-1 bg-brand"></div>
    </header>

    <main class="mx-auto max-w-md px-4 pt-4 pb-28">
        <p data-alert hidden role="alert" class="mb-4 rounded-xl bg-danger px-4 py-3 font-semibold text-white"></p>

        {{-- 1. Vincular el celular con el código del panel (CAP-05). --}}
        <section data-screen="pair" hidden>
            <h1 class="mb-2 text-2xl font-extrabold">Vincular este celular</h1>
            <p class="mb-6 text-ink-soft">Pide al gerente o al administrador el código del dispositivo. Está en el panel, en Catálogos &gt; Dispositivos.</p>
            <form data-pair-form class="space-y-4">
                <label for="pair-code" class="block text-lg font-semibold">Código</label>
                <input id="pair-code" name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="9"
                    placeholder="K7QF-3MZP"
                    class="block w-full rounded-xl border-2 border-line bg-white px-4 py-4 text-center font-mono text-3xl font-extrabold tracking-widest uppercase focus:border-brand focus:outline-none">
                <button type="submit" class="w-full rounded-xl bg-brand px-6 py-5 text-xl font-extrabold text-ink active:bg-brand-hover">Vincular</button>
            </form>
        </section>

        {{-- 2. Inicio: escanear y ver la cola. --}}
        <section data-screen="home" hidden>
            <div class="mb-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-line">
                <p class="text-sm text-ink-soft">Sitio</p>
                <p data-site-name class="text-xl font-extrabold"></p>
                <p data-checker-name class="text-sm text-ink-soft"></p>
            </div>

            <button type="button" data-action="scan" class="mb-3 flex w-full items-center justify-center gap-3 rounded-2xl bg-brand px-6 py-8 text-2xl font-extrabold text-ink shadow-sm active:bg-brand-hover">
                <svg class="size-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M3 7V4h3M21 7V4h-3M3 17v3h3M21 17v3h-3M7 12h10"/></svg>
                Escanear camión
            </button>
            <button type="button" data-action="pick-truck" class="mb-6 w-full rounded-xl border-2 border-ink px-4 py-3 font-semibold">El QR no se lee: elegir de la lista</button>

            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-lg font-extrabold">Acarreos de hoy <span data-today-count class="text-ink-soft"></span></h2>
                <button type="button" data-action="sync" class="rounded-lg bg-ink px-3 py-2 text-sm font-semibold text-white">Enviar ahora</button>
            </div>
            <p data-queue-summary class="mb-3 text-sm text-ink-soft"></p>
            <ul data-recent class="space-y-2"></ul>

            <button type="button" data-action="refresh-config" class="mt-8 w-full text-sm font-semibold text-ink-soft underline">Actualizar camiones y materiales</button>
        </section>

        {{-- 3. Cámara para leer el QR del camión. --}}
        <section data-screen="scan" hidden>
            <h1 class="mb-3 text-xl font-extrabold">Apunta al QR del camión</h1>
            <div class="relative overflow-hidden rounded-2xl bg-ink">
                <video data-video playsinline muted class="aspect-[3/4] w-full object-cover"></video>
                <div class="pointer-events-none absolute inset-10 rounded-2xl border-4 border-brand"></div>
            </div>
            <p data-scan-hint class="mt-3 text-center text-ink-soft">Buscando QR…</p>
            <button type="button" data-action="home" class="mt-4 w-full rounded-xl border-2 border-ink px-4 py-4 text-lg font-semibold">Cancelar</button>
        </section>

        {{-- 3b. Lista de camiones cuando el QR no se puede leer. --}}
        <section data-screen="trucks" hidden>
            <h1 class="mb-3 text-xl font-extrabold">Elige el camión</h1>
            <input type="search" data-truck-filter placeholder="Número económico o placa" class="mb-3 block w-full rounded-xl border-2 border-line bg-white px-4 py-3 text-lg focus:border-brand focus:outline-none">
            <ul data-truck-list class="mb-4 space-y-2"></ul>
            <button type="button" data-action="home" class="w-full rounded-xl border-2 border-ink px-4 py-4 text-lg font-semibold">Cancelar</button>
        </section>

        {{-- 4. Datos del acarreo. --}}
        <section data-screen="capture" hidden>
            <div class="mb-4 rounded-2xl bg-ink p-4 text-white">
                <p class="text-sm text-steel-light">Camión</p>
                <p data-truck-number class="text-4xl font-extrabold text-brand"></p>
                <p data-truck-detail class="text-sm"></p>
                <p data-truck-warning hidden class="mt-2 rounded-lg bg-brand px-3 py-2 text-sm font-semibold text-ink"></p>
            </div>

            <form data-capture-form class="space-y-6">
                <fieldset>
                    <legend class="mb-2 text-lg font-extrabold">Sentido</legend>
                    <div data-directions class="grid grid-cols-2 gap-2"></div>
                </fieldset>

                <fieldset>
                    <legend class="mb-2 text-lg font-extrabold">Material</legend>
                    <div data-materials class="grid grid-cols-2 gap-2"></div>
                </fieldset>

                <fieldset>
                    <legend class="mb-2 text-lg font-extrabold">Llenado</legend>
                    <div data-fills class="grid grid-cols-4 gap-2"></div>
                </fieldset>

                <div data-route-field hidden>
                    <label for="route" class="mb-2 block text-lg font-extrabold">Ruta</label>
                    <select id="route" data-route class="block w-full rounded-xl border-2 border-line bg-white px-4 py-4 text-lg"></select>
                </div>

                <div>
                    <p class="mb-2 text-lg font-extrabold">Foto</p>
                    <label class="flex w-full cursor-pointer items-center justify-center gap-3 rounded-xl border-2 border-dashed border-ink px-4 py-5 text-lg font-semibold">
                        <input type="file" accept="image/*" capture="environment" data-photo class="sr-only">
                        <span data-photo-label>Tomar foto</span>
                    </label>
                    <img data-photo-preview alt="Foto del acarreo" hidden class="mt-3 max-h-48 w-full rounded-xl object-cover">
                </div>

                <p data-location class="text-sm text-ink-soft">Obteniendo ubicación…</p>

                <div class="fixed inset-x-0 bottom-0 border-t border-line bg-white p-4 pb-[max(1rem,env(safe-area-inset-bottom))]">
                    <div class="mx-auto flex max-w-md gap-3">
                        <button type="button" data-action="home" class="rounded-xl border-2 border-ink px-5 py-5 text-lg font-semibold">Cancelar</button>
                        <button type="submit" data-submit class="flex-1 rounded-xl bg-brand px-6 py-5 text-xl font-extrabold text-ink active:bg-brand-hover disabled:opacity-50">Registrar</button>
                    </div>
                </div>
            </form>
        </section>

        {{-- 5. Confirmación. --}}
        <section data-screen="done" hidden class="pt-10 text-center">
            <div class="mx-auto mb-6 flex size-32 items-center justify-center rounded-full bg-ok text-white">
                <svg class="size-20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
            </div>
            <h1 class="text-3xl font-extrabold">Acarreo guardado</h1>
            <p data-done-detail class="mt-2 text-lg text-ink-soft"></p>
            <button type="button" data-action="scan" class="mt-10 w-full rounded-2xl bg-brand px-6 py-6 text-2xl font-extrabold text-ink">Siguiente camión</button>
            <button type="button" data-action="home" class="mt-3 w-full rounded-xl border-2 border-ink px-4 py-4 text-lg font-semibold">Ir al inicio</button>
        </section>
    </main>

    <noscript><p class="p-6 text-center">Activa JavaScript para usar la app del checador.</p></noscript>
</body>
</html>
