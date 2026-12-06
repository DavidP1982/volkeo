<x-catalogs.layout title="Rutas" create-route="catalogs.routes.create" create-label="Nueva ruta" :can-create="auth()->user()->can('create', App\Domain\Catalogs\Models\HaulRoute::class)">
    <p class="mb-4 text-sm text-ink-soft">Cada ruta une un sitio de origen con uno de destino. Las tarifas a transportistas se fijan por ruta.</p>

    <x-catalogs.table :head="['Origen', 'Destino', 'Distancia', 'Estado']" :empty="$routes->isEmpty()">
        @foreach ($routes as $route)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 font-semibold">{{ $route->origin->name }}</td>
                <td class="px-4 py-3 font-semibold">{{ $route->destination->name }}</td>
                <td class="px-4 py-3">{{ $route->distance_km !== null ? $route->distance_km.' km' : '—' }}</td>
                <td class="px-4 py-3"><x-status-badge :active="$route->is_active" /></td>
                <td class="px-4 py-3 text-right"><a href="{{ route('catalogs.routes.edit', $route) }}" class="font-semibold text-brand-ink hover:underline">{{ auth()->user()->can('update', $route) ? 'Editar' : 'Ver' }}</a></td>
            </tr>
        @endforeach
    </x-catalogs.table>

    <div class="mt-4">{{ $routes->links() }}</div>
</x-catalogs.layout>
