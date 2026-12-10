{{-- Catálogo comercial: planes y paquetes de créditos (MAS-02). --}}
<x-layouts.app title="Catálogo comercial">
    <h1 class="text-2xl font-extrabold">Catálogo comercial</h1>
    <p class="mb-6 text-sm text-ink-soft">Cada plan o paquete se liga a un precio que se crea primero en Stripe. El importe aquí debe ser igual al de Stripe. No se borran: se desactivan.</p>

    <x-flash />

    <div class="mb-3 flex items-center justify-between">
        <h2 class="text-lg font-extrabold">Planes</h2>
        @can('platform.manage')
            <a href="{{ route('platform.catalog.plans.create') }}" class="rounded-lg bg-brand px-4 py-2 font-semibold text-ink hover:bg-brand-hover">Nuevo plan</a>
        @endcan
    </div>
    <x-catalogs.table :head="['Nombre', 'Precio', 'Periodo', 'Acarreos al mes', 'Precio en Stripe', 'Estatus']" :empty="$plans->isEmpty()">
        @foreach ($plans as $plan)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 font-semibold">{{ $plan->name }}</td>
                <td class="px-4 py-3 whitespace-nowrap">${{ number_format((float) $plan->price, 2) }} {{ strtoupper($plan->currency) }}</td>
                <td class="px-4 py-3">{{ $plan->interval === 'year' ? 'Anual' : 'Mensual' }}</td>
                <td class="px-4 py-3">{{ number_format($plan->hauls_included) }}</td>
                <td class="px-4 py-3 font-mono text-xs">{{ $plan->stripe_price_id }}</td>
                <td class="px-4 py-3">{{ $plan->is_active ? 'Activo' : 'Inactivo' }}</td>
                <td class="px-4 py-3 text-right"><a href="{{ route('platform.catalog.plans.edit', $plan) }}" class="font-semibold text-brand-ink hover:underline">{{ auth()->user()->can('platform.manage') ? 'Editar' : 'Ver' }}</a></td>
            </tr>
        @endforeach
    </x-catalogs.table>

    <div class="mt-8 mb-3 flex items-center justify-between">
        <h2 class="text-lg font-extrabold">Paquetes de créditos</h2>
        @can('platform.manage')
            <a href="{{ route('platform.catalog.packs.create') }}" class="rounded-lg bg-brand px-4 py-2 font-semibold text-ink hover:bg-brand-hover">Nuevo paquete</a>
        @endcan
    </div>
    <x-catalogs.table :head="['Nombre', 'Precio', 'Créditos', 'Precio en Stripe', 'Estatus']" :empty="$packs->isEmpty()">
        @foreach ($packs as $pack)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 font-semibold">{{ $pack->name }}</td>
                <td class="px-4 py-3 whitespace-nowrap">${{ number_format((float) $pack->price, 2) }} {{ strtoupper($pack->currency) }}</td>
                <td class="px-4 py-3">{{ number_format($pack->credits) }}</td>
                <td class="px-4 py-3 font-mono text-xs">{{ $pack->stripe_price_id }}</td>
                <td class="px-4 py-3">{{ $pack->is_active ? 'Activo' : 'Inactivo' }}</td>
                <td class="px-4 py-3 text-right"><a href="{{ route('platform.catalog.packs.edit', $pack) }}" class="font-semibold text-brand-ink hover:underline">{{ auth()->user()->can('platform.manage') ? 'Editar' : 'Ver' }}</a></td>
            </tr>
        @endforeach
    </x-catalogs.table>
</x-layouts.app>
