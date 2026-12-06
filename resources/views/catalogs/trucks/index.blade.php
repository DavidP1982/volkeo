<x-catalogs.layout title="Camiones" create-route="catalogs.trucks.create" create-label="Nuevo camión" :can-create="auth()->user()->can('create', App\Domain\Catalogs\Models\Truck::class)">
    <x-catalogs.search :value="$search" placeholder="Buscar por número económico, placa o tag" />

    <x-catalogs.table :head="['Número', 'Placa', 'Transportista', 'Capacidad', 'Tag', 'Estado']" :empty="$trucks->isEmpty()">
        @foreach ($trucks as $truck)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 font-semibold">{{ $truck->economic_number }}</td>
                <td class="px-4 py-3 font-mono">{{ $truck->plate }}</td>
                <td class="px-4 py-3">{{ $truck->carrier?->name ?? '—' }}</td>
                <td class="whitespace-nowrap px-4 py-3">{{ $truck->effectiveCapacity() }} m³</td>
                <td class="px-4 py-3 font-mono text-xs">{{ $truck->tag ?? '—' }}</td>
                <td class="px-4 py-3"><x-status-badge :active="$truck->is_active" /></td>
                <td class="whitespace-nowrap px-4 py-3 text-right">
                    <a href="{{ route('catalogs.trucks.qr', $truck) }}" class="mr-3 font-semibold text-brand-ink hover:underline">QR</a>
                    <a href="{{ route('catalogs.trucks.edit', $truck) }}" class="font-semibold text-brand-ink hover:underline">{{ auth()->user()->can('update', $truck) ? 'Editar' : 'Ver' }}</a>
                </td>
            </tr>
        @endforeach
    </x-catalogs.table>

    <div class="mt-4">{{ $trucks->links() }}</div>
</x-catalogs.layout>
