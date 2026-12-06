<x-catalogs.layout title="Sitios" create-route="catalogs.sites.create" create-label="Nuevo sitio" :can-create="auth()->user()->can('create', App\Domain\Catalogs\Models\Site::class)">
    <x-catalogs.search :value="$search" placeholder="Buscar por nombre o ciudad" />

    <x-catalogs.table :head="['Nombre', 'Tipo', 'Ciudad', 'Frentes', 'Estado']" :empty="$sites->isEmpty()">
        @foreach ($sites as $site)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 font-semibold">{{ $site->name }}</td>
                <td class="px-4 py-3">{{ $site->type->label() }}</td>
                <td class="px-4 py-3">{{ collect([$site->city, $site->state])->filter()->join(', ') }}</td>
                <td class="px-4 py-3">{{ $site->faces_count }}</td>
                <td class="px-4 py-3"><x-status-badge :active="$site->is_active" /></td>
                <td class="px-4 py-3 text-right"><a href="{{ route('catalogs.sites.edit', $site) }}" class="font-semibold text-brand-ink hover:underline">{{ auth()->user()->can('update', $site) ? 'Editar' : 'Ver' }}</a></td>
            </tr>
        @endforeach
    </x-catalogs.table>

    <div class="mt-4">{{ $sites->links() }}</div>
</x-catalogs.layout>
