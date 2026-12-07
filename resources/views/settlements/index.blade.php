{{-- Lista de cortes (COR-02). --}}
<x-layouts.app title="Cortes">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold">Cortes</h1>
            <p class="text-sm text-ink-soft">Cierre de un periodo para pagar a un transportista o chofer. Solo entran acarreos validados que no estén en otro corte.</p>
        </div>
        @can('create', App\Domain\Settlements\Models\Settlement::class)
            <a href="{{ route('settlements.create') }}" class="rounded-lg bg-brand px-4 py-2.5 font-semibold text-ink hover:bg-brand-hover">Generar corte</a>
        @endcan
    </div>

    <x-flash />

    <nav class="mb-4 flex flex-wrap gap-2 text-sm" aria-label="Filtrar por estatus">
        <a href="{{ route('settlements.index') }}" @class(['rounded-full px-3 py-1 font-semibold ring-1 ring-line', 'bg-ink text-white' => $status === null])>Todos</a>
        @foreach ($statuses as $option)
            <a href="{{ route('settlements.index', ['estatus' => $option->value]) }}" @class(['rounded-full px-3 py-1 font-semibold ring-1 ring-line', 'bg-ink text-white' => $status === $option])>{{ $option->label() }}</a>
        @endforeach
    </nav>

    <x-catalogs.table :head="['Folio', 'Pago a', 'Periodo', 'Viajes', 'Volumen', 'Neto', 'Estatus']" :empty="$settlements->isEmpty()">
        @foreach ($settlements as $settlement)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 font-semibold whitespace-nowrap">{{ $settlement->folio() }}</td>
                <td class="px-4 py-3">{{ $settlement->payeeName() }} <span class="text-xs text-ink-soft">{{ $settlement->carrier_id ? 'Transportista' : 'Chofer' }}</span></td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $settlement->period_from->format('d/m/Y') }} – {{ $settlement->period_to->format('d/m/Y') }}</td>
                <td class="px-4 py-3">{{ number_format($settlement->trips) }}</td>
                <td class="px-4 py-3 whitespace-nowrap">{{ number_format((float) $settlement->volume, 2) }} m³</td>
                <td class="px-4 py-3 font-semibold whitespace-nowrap">${{ number_format((float) $settlement->net_amount, 2) }}</td>
                <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $settlement->status->badgeClasses() }}">{{ $settlement->status->label() }}</span></td>
                <td class="px-4 py-3 text-right"><a href="{{ route('settlements.show', $settlement) }}" class="font-semibold text-brand-ink hover:underline">Ver</a></td>
            </tr>
        @endforeach
    </x-catalogs.table>

    <div class="mt-4">{{ $settlements->links() }}</div>
</x-layouts.app>
