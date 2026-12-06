<x-catalogs.layout title="Materiales" create-route="catalogs.materials.create" create-label="Nuevo material" :can-create="auth()->user()->can('create', App\Domain\Catalogs\Models\Material::class)">
    <x-catalogs.table :head="['Nombre', 'Unidad', 'Densidad (t/m³)', 'Estado']" :empty="$materials->isEmpty()">
        @foreach ($materials as $material)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 font-semibold">{{ $material->name }}</td>
                <td class="px-4 py-3">{{ $material->unit->short() }}</td>
                <td class="px-4 py-3">{{ $material->density ?? '—' }}</td>
                <td class="px-4 py-3"><x-status-badge :active="$material->is_active" /></td>
                <td class="px-4 py-3 text-right"><a href="{{ route('catalogs.materials.edit', $material) }}" class="font-semibold text-brand-ink hover:underline">{{ auth()->user()->can('update', $material) ? 'Editar' : 'Ver' }}</a></td>
            </tr>
        @endforeach
    </x-catalogs.table>

    <div class="mt-4">{{ $materials->links() }}</div>
</x-catalogs.layout>
