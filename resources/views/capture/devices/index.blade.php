<x-catalogs.layout title="Dispositivos" create-route="catalogs.devices.create" create-label="Nuevo dispositivo" :can-create="auth()->user()->can('create', App\Domain\Capture\Models\Device::class)">
    <p class="mb-4 max-w-3xl text-sm text-ink-soft">Celulares con la app del checador y arcos o postes autónomos. Cada uno se vincula con un código de un solo uso y se puede revocar en cualquier momento.</p>

    <x-catalogs.table :head="['Nombre', 'Tipo', 'Sitio', 'Checador', 'Estado', 'Último contacto']" :empty="$devices->isEmpty()">
        @foreach ($devices as $device)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 font-semibold">{{ $device->name }}</td>
                <td class="px-4 py-3">{{ $device->type->label() }}</td>
                <td class="px-4 py-3">{{ $device->site->name }}</td>
                <td class="px-4 py-3">{{ $device->user?->name ?? '—' }}</td>
                <td class="px-4 py-3"><x-capture.device-status :device="$device" /></td>
                <td class="whitespace-nowrap px-4 py-3">{{ $device->last_seen_at?->timezone($timezone)->format('d/m/Y H:i') ?? '—' }}</td>
                <td class="px-4 py-3 text-right"><a href="{{ route('catalogs.devices.edit', $device) }}" class="font-semibold text-brand-ink hover:underline">{{ auth()->user()->can('update', $device) ? 'Administrar' : 'Ver' }}</a></td>
            </tr>
        @endforeach
    </x-catalogs.table>

    <div class="mt-4">{{ $devices->links() }}</div>
</x-catalogs.layout>
