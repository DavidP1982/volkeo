{{-- Diseño de las pantallas sin sesión: inicio de sesión, contraseña, invitación. --}}
@props(['title' => null])
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#22252a">
    <title>{{ $title ?? 'Volkeo' }} · Volkeo</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface font-sans text-ink antialiased">
    <main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-6 py-12">
        <div class="mb-8 text-center">
            <x-logo class="text-5xl" />
            <p class="mt-3 text-sm text-ink-soft">Control de acarreos de material en tiempo real</p>
        </div>
        <div class="rounded-2xl border-t-4 border-brand bg-white p-8 shadow-sm ring-1 ring-line">
            {{ $slot }}
        </div>
    </main>
</body>
</html>
