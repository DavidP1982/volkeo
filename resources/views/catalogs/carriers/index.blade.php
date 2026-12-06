<x-catalogs.layout title="Transportistas" create-route="catalogs.carriers.create" create-label="Nuevo transportista" :can-create="auth()->user()->can('create', App\Domain\Catalogs\Models\Carrier::class)">
    <x-catalogs.search :value="$search" placeholder="Buscar por nombre o RFC" />

    <x-catalogs.table :head="['Nombre', 'RFC', 'Contacto', 'Choferes', 'Estado']" :empty="$carriers->isEmpty()">
        @foreach ($carriers as $carrier)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 font-semibold">{{ $carrier->name }}</td>
                <td class="px-4 py-3 font-mono text-xs">{{ $carrier->rfc ?? '—' }}</td>
                <td class="px-4 py-3">{{ collect([$carrier->contact_name, $carrier->phone])->filter()->join(' · ') ?: '—' }}</td>
                <td class="px-4 py-3">{{ $carrier->drivers_count }}</td>
                <td class="px-4 py-3"><x-status-badge :active="$carrier->is_active" /></td>
                <td class="px-4 py-3 text-right"><a href="{{ route('catalogs.carriers.edit', $carrier) }}" class="font-semibold text-brand-ink hover:underline">{{ auth()->user()->can('update', $carrier) ? 'Editar' : 'Ver' }}</a></td>
            </tr>
        @endforeach
    </x-catalogs.table>

    <div class="mt-4">{{ $carriers->links() }}</div>
</x-catalogs.layout>
