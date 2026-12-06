<x-catalogs.layout title="Choferes" create-route="catalogs.drivers.create" create-label="Nuevo chofer" :can-create="auth()->user()->can('create', App\Domain\Catalogs\Models\Driver::class)">
    <x-catalogs.search :value="$search" placeholder="Buscar por nombre" />

    <x-catalogs.table :head="['Nombre', 'Transportista', 'Licencia', 'Teléfono', 'Estado']" :empty="$drivers->isEmpty()">
        @foreach ($drivers as $driver)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 font-semibold">{{ $driver->name }}</td>
                <td class="px-4 py-3">{{ $driver->carrier?->name ?? '—' }}</td>
                <td class="px-4 py-3">{{ $driver->license_number ?? '—' }}</td>
                <td class="px-4 py-3">{{ $driver->phone ?? '—' }}</td>
                <td class="px-4 py-3"><x-status-badge :active="$driver->is_active" /></td>
                <td class="px-4 py-3 text-right"><a href="{{ route('catalogs.drivers.edit', $driver) }}" class="font-semibold text-brand-ink hover:underline">{{ auth()->user()->can('update', $driver) ? 'Editar' : 'Ver' }}</a></td>
            </tr>
        @endforeach
    </x-catalogs.table>

    <div class="mt-4">{{ $drivers->links() }}</div>
</x-catalogs.layout>
