{{-- Hoja imprimible con el QR firmado del camión (CAT-04). Sin menú, lista para imprimir. --}}
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR {{ $truck->economic_number }} · Volkeo</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-surface font-sans text-ink antialiased print:bg-white">
    <div class="mx-auto flex max-w-md items-center justify-between px-6 py-4 print:hidden">
        <a href="{{ route('catalogs.trucks.edit', $truck) }}" class="font-semibold text-brand-ink hover:underline">← Volver</a>
        <button type="button" onclick="window.print()" class="rounded-lg bg-brand px-5 py-2.5 font-semibold text-ink hover:bg-brand-hover">Imprimir</button>
    </div>

    <main class="mx-auto my-6 max-w-md rounded-2xl border-t-8 border-brand bg-white p-8 text-center shadow-sm ring-1 ring-line print:my-0 print:shadow-none">
        <x-logo class="text-3xl" />
        <p class="mt-6 text-5xl font-extrabold tracking-tight">{{ $truck->economic_number }}</p>
        <p class="mt-2 font-mono text-2xl">{{ $truck->plate }}</p>
        @if ($truck->carrier)
            <p class="mt-1 text-ink-soft">{{ $truck->carrier->name }}</p>
        @endif
        <div class="mx-auto mt-6 w-64 [&_svg]:h-auto [&_svg]:w-full">{!! $svg !!}</div>
        <p class="mt-4 text-sm text-ink-soft">Capacidad {{ $truck->effectiveCapacity() }} m³ · QR versión {{ $truck->qr_version }}</p>
    </main>
</body>
</html>
