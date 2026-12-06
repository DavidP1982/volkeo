@php $canReview = auth()->user()->can('reviewAny', App\Domain\Hauls\Models\Haul::class); @endphp
<x-layouts.app title="Acarreos">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-2xl font-extrabold">Acarreos</h1>
        <p class="text-sm text-ink-soft">
            <span class="text-2xl font-extrabold text-ink">{{ number_format($totals['trips']) }}</span> viajes ·
            <span class="text-2xl font-extrabold text-ink">{{ number_format((float) $totals['volume'], 2) }}</span> m³
        </p>
    </div>

    <x-flash />
    @error('export')
        <p class="mb-4 rounded-lg bg-danger/10 px-4 py-3 font-semibold text-danger">{{ $message }}</p>
    @enderror

    <form method="GET" action="{{ route('hauls.index') }}" class="mb-6 grid grid-cols-2 gap-x-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-line sm:grid-cols-4 lg:grid-cols-8">
        <x-field name="from" label="Desde" type="date" :value="$filters['from']" />
        <x-field name="to" label="Hasta" type="date" :value="$filters['to']" />
        <x-select name="site_id" label="Sitio" :value="$filters['site_id'] ?? null" :options="$sites" placeholder="Todos" />
        <x-select name="truck_id" label="Camión" :value="$filters['truck_id'] ?? null" :options="$trucks" placeholder="Todos" />
        <x-select name="carrier_id" label="Transportista" :value="$filters['carrier_id'] ?? null" :options="$carriers" placeholder="Todos" />
        <x-select name="material_id" label="Material" :value="$filters['material_id'] ?? null" :options="$materials" placeholder="Todos" />
        <x-select name="status" label="Estado" :value="$filters['status'] ?? null" :options="$statuses" placeholder="Todos" />
        <x-select name="flag" label="Marca" :value="$filters['flag'] ?? null" :options="$flags" placeholder="Todas" />
        <div class="col-span-full flex items-center gap-4">
            <button type="submit" class="rounded-lg bg-ink px-5 py-2.5 font-semibold text-white">Filtrar</button>
            <a href="{{ route('hauls.index') }}" class="font-semibold text-ink-soft hover:text-ink">Limpiar</a>
            @can('export', App\Domain\Hauls\Models\Haul::class)
                <span class="ml-auto flex gap-2">
                    <a href="{{ route('hauls.export.excel', request()->query()) }}" class="rounded-lg border border-ink px-4 py-2.5 font-semibold hover:bg-ink hover:text-white">Excel</a>
                    <a href="{{ route('hauls.export.pdf', request()->query()) }}" class="rounded-lg border border-ink px-4 py-2.5 font-semibold hover:bg-ink hover:text-white">PDF</a>
                </span>
            @endcan
        </div>
    </form>

    <form method="POST" action="{{ route('hauls.bulk-validate') }}">
        @csrf
        @if ($canReview && $hauls->isNotEmpty())
            <div class="mb-3 flex justify-end">
                <button type="submit" class="rounded-lg bg-brand px-4 py-2.5 font-semibold text-ink hover:bg-brand-hover">Validar marcados</button>
            </div>
        @endif

        <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-line">
            <table class="min-w-full text-sm">
                <thead class="border-b border-line text-left text-ink-soft">
                    <tr>
                        @if ($canReview)<th class="px-4 py-3"><span class="sr-only">Marcar</span></th>@endif
                        <th class="px-4 py-3 font-semibold">Fecha y hora</th>
                        <th class="px-4 py-3 font-semibold">Camión</th>
                        <th class="px-4 py-3 font-semibold">Transportista</th>
                        <th class="px-4 py-3 font-semibold">Material</th>
                        <th class="px-4 py-3 font-semibold">Sitio</th>
                        <th class="px-4 py-3 text-right font-semibold">m³</th>
                        <th class="px-4 py-3 font-semibold">Estado</th>
                        <th class="px-4 py-3"><span class="sr-only">Detalle</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($hauls as $haul)
                        <tr class="border-b border-line last:border-0">
                            @if ($canReview)
                                <td class="px-4 py-3">
                                    @if ($haul->status === App\Domain\Hauls\Enums\HaulStatus::Pending && $haul->settlement_id === null)
                                        <input type="checkbox" name="hauls[]" value="{{ $haul->id }}" aria-label="Marcar acarreo {{ $haul->id }}" class="size-4 rounded border-line text-brand focus:ring-brand">
                                    @endif
                                </td>
                            @endif
                            <td class="whitespace-nowrap px-4 py-3">{{ $haul->occurred_at->timezone($timezone)->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $haul->truck?->economic_number ?? $haul->truck_tag ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $haul->carrier?->name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $haul->material?->name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $haul->site->name }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $haul->volume ?? '—' }}</td>
                            <td class="px-4 py-3"><div class="flex flex-wrap gap-1"><x-hauls.status :status="$haul->status" /><x-hauls.flags :flags="$haul->flags" /></div></td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('hauls.show', $haul) }}" class="font-semibold text-brand-ink hover:underline">Ver</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-8 text-center text-ink-soft">No hay acarreos con estos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    <div class="mt-4">{{ $hauls->links() }}</div>
</x-layouts.app>
