{{--
    Marco de las pantallas de catálogos: título, pestañas y botón "Nuevo".
    $createRoute: ruta del alta; el botón solo aparece con permiso ($canCreate).
--}}
@props(['title', 'createRoute' => null, 'createLabel' => 'Nuevo', 'canCreate' => false])
<x-layouts.app :title="$title">
    @php
        $tabs = [
            ['catalogs.sites.index', 'Sitios', \App\Domain\Catalogs\Models\Site::class],
            ['catalogs.routes.index', 'Rutas', \App\Domain\Catalogs\Models\HaulRoute::class],
            ['catalogs.trucks.index', 'Camiones', \App\Domain\Catalogs\Models\Truck::class],
            ['catalogs.materials.index', 'Materiales', \App\Domain\Catalogs\Models\Material::class],
            ['catalogs.carriers.index', 'Transportistas', \App\Domain\Catalogs\Models\Carrier::class],
            ['catalogs.drivers.index', 'Choferes', \App\Domain\Catalogs\Models\Driver::class],
            ['catalogs.devices.index', 'Dispositivos', \App\Domain\Capture\Models\Device::class],
        ];
    @endphp
    <nav class="mb-6 flex gap-1 overflow-x-auto border-b border-line text-sm font-semibold" aria-label="Catálogos">
        @foreach ($tabs as [$routeName, $tabLabel, $model])
            @can('viewAny', $model)
                @php $current = request()->routeIs(\Illuminate\Support\Str::beforeLast($routeName, '.').'.*'); @endphp
                <a href="{{ route($routeName) }}" @class([
                    '-mb-px whitespace-nowrap border-b-4 px-4 py-2',
                    'border-brand text-ink' => $current,
                    'border-transparent text-ink-soft hover:text-ink' => ! $current,
                ]) @if ($current) aria-current="page" @endif>{{ $tabLabel }}</a>
            @endcan
        @endforeach
        @php
            $canImport = collect(\App\Domain\Catalogs\Enums\CatalogImportType::cases())
                ->contains(fn ($type) => auth()->user()->can('create', $type->modelClass()));
            $importing = request()->routeIs('catalogs.import.*');
        @endphp
        @if ($canImport)
            <a href="{{ route('catalogs.import.create') }}" @class([
                '-mb-px whitespace-nowrap border-b-4 px-4 py-2',
                'border-brand text-ink' => $importing,
                'border-transparent text-ink-soft hover:text-ink' => ! $importing,
            ]) @if ($importing) aria-current="page" @endif>Importar</a>
        @endif
    </nav>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-extrabold">{{ $title }}</h1>
        @if ($createRoute && $canCreate)
            <a href="{{ route($createRoute) }}" class="rounded-lg bg-brand px-4 py-2.5 font-semibold text-ink hover:bg-brand-hover">{{ $createLabel }}</a>
        @endif
    </div>

    <x-flash />

    {{ $slot }}
</x-layouts.app>
