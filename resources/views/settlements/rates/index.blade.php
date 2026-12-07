{{-- Tarifas de acarreo (COR-01). --}}
<x-layouts.app title="Tarifas">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold">Tarifas</h1>
            <p class="text-sm text-ink-soft">A cada acarreo le toca la tarifa activa más específica vigente ese día: primero por ruta, luego transportista, material y sitio. Vacío significa "cualquiera".</p>
        </div>
        @can('create', App\Domain\Settlements\Models\Rate::class)
            <a href="{{ route('rates.create') }}" class="rounded-lg bg-brand px-4 py-2.5 font-semibold text-ink hover:bg-brand-hover">Nueva tarifa</a>
        @endcan
    </div>

    <x-flash />

    <x-catalogs.table :head="['Ruta', 'Sitio', 'Transportista', 'Material', 'Precio', 'Vigencia', 'Estado']" :empty="$rates->isEmpty()">
        @foreach ($rates as $rate)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3">{{ $rate->route?->label() ?? 'Cualquiera' }}</td>
                <td class="px-4 py-3">{{ $rate->site?->name ?? 'Cualquiera' }}</td>
                <td class="px-4 py-3">{{ $rate->carrier?->name ?? 'Cualquiera' }}</td>
                <td class="px-4 py-3">{{ $rate->material?->name ?? 'Cualquiera' }}</td>
                <td class="px-4 py-3 font-semibold whitespace-nowrap">${{ number_format((float) $rate->price, 2) }} / {{ $rate->unit->short() }}</td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $rate->valid_from->format('d/m/Y') }} – {{ $rate->valid_to?->format('d/m/Y') ?? 'sin fin' }}</td>
                <td class="px-4 py-3"><x-status-badge :active="$rate->is_active" /></td>
                <td class="px-4 py-3 text-right"><a href="{{ route('rates.edit', $rate) }}" class="font-semibold text-brand-ink hover:underline">{{ auth()->user()->can('update', $rate) ? 'Editar' : 'Ver' }}</a></td>
            </tr>
        @endforeach
    </x-catalogs.table>

    <div class="mt-4">{{ $rates->links() }}</div>
</x-layouts.app>
