{{-- Diseño de las pantallas sin sesión: inicio de sesión, contraseña, invitación. --}}
@props(['title' => null])
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Volkeo' }} · Volkeo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface text-ink antialiased">
    <main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-6 py-12">
        <p class="mb-8 text-center text-2xl font-bold tracking-tight text-brand">Volkeo</p>
        <div class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-line">
            {{ $slot }}
        </div>
    </main>
</body>
</html>
