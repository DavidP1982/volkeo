{{-- Diseño del panel para usuarios con sesión. --}}
@props(['title' => null])
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Panel' }} · Volkeo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface text-ink antialiased">
    <header class="border-b border-line bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <a href="{{ route('panel') }}" class="text-xl font-bold text-brand">Volkeo</a>
            <nav class="flex items-center gap-6 text-sm">
                @can('audit.view')
                    <a href="{{ route('audit.index') }}" class="hover:text-brand">Bitácora</a>
                @endcan
                <a href="{{ route('security.show') }}" class="hover:text-brand">Seguridad</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="hover:text-brand">Cerrar sesión</button>
                </form>
            </nav>
        </div>
    </header>
    <main class="mx-auto max-w-6xl px-6 py-8">
        {{ $slot }}
    </main>
</body>
</html>
