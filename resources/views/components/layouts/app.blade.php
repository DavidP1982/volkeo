{{-- Diseño del panel para usuarios con sesión. --}}
@props(['title' => null])
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#22252a">
    <title>{{ $title ?? 'Panel' }} · Volkeo</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface font-sans text-ink antialiased">
    <header class="bg-ink text-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <a href="{{ route('panel') }}" class="text-2xl"><x-logo dark /></a>
            <nav class="flex items-center gap-6 text-sm font-semibold">
                @php
                    $catalogHome = collect([
                        'catalogs.sites.index' => \App\Domain\Catalogs\Models\Site::class,
                        'catalogs.trucks.index' => \App\Domain\Catalogs\Models\Truck::class,
                        'catalogs.materials.index' => \App\Domain\Catalogs\Models\Material::class,
                        'catalogs.carriers.index' => \App\Domain\Catalogs\Models\Carrier::class,
                    ])->filter(fn ($model) => auth()->user()->can('viewAny', $model))->keys()->first();
                @endphp
                @can('platform.view')
                    <a href="{{ route('platform.tenants.index') }}" @class(['hover:text-brand', 'text-brand' => request()->routeIs('platform.tenants.*')])>Clientes</a>
                    <a href="{{ route('platform.catalog.index') }}" @class(['hover:text-brand', 'text-brand' => request()->routeIs('platform.catalog.*')])>Catálogo comercial</a>
                @endcan
                @can('viewAny', \App\Domain\Hauls\Models\Haul::class)
                    <a href="{{ route('hauls.index') }}" @class(['hover:text-brand', 'text-brand' => request()->routeIs('hauls.*')])>Acarreos</a>
                @endcan
                @if ($catalogHome)
                    <a href="{{ route($catalogHome) }}" @class(['hover:text-brand', 'text-brand' => request()->routeIs('catalogs.*')])>Catálogos</a>
                @endif
                @can('viewAny', \App\Domain\Settlements\Models\Rate::class)
                    <a href="{{ route('rates.index') }}" @class(['hover:text-brand', 'text-brand' => request()->routeIs('rates.*')])>Tarifas</a>
                @endcan
                @can('viewAny', \App\Domain\Settlements\Models\Settlement::class)
                    <a href="{{ route('settlements.index') }}" @class(['hover:text-brand', 'text-brand' => request()->routeIs('settlements.*')])>Cortes</a>
                @endcan
                @if (app(\App\Support\Tenancy\TenantContext::class)->get() && auth()->user()->can('viewBilling', app(\App\Support\Tenancy\TenantContext::class)->get()))
                    <a href="{{ route('billing.index') }}" @class(['hover:text-brand', 'text-brand' => request()->routeIs('billing.*')])>Facturación</a>
                @endif
                @can('viewAny', \App\Models\User::class)
                    <a href="{{ route('users.index') }}" @class(['hover:text-brand', 'text-brand' => request()->routeIs('users.*')])>Usuarios</a>
                @endcan
                @can('audit.view')
                    <a href="{{ route('audit.index') }}" @class(['hover:text-brand', 'text-brand' => request()->routeIs('audit.*')])>Bitácora</a>
                @endcan
                <a href="{{ route('security.show') }}" @class(['hover:text-brand', 'text-brand' => request()->routeIs('security.*')])>Seguridad</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="hover:text-brand">Cerrar sesión</button>
                </form>
            </nav>
        </div>
        <div class="h-1 bg-brand"></div>
    </header>
    <x-billing-banner />

    <main class="mx-auto max-w-6xl px-6 py-8">
        {{ $slot }}
    </main>
</body>
</html>
