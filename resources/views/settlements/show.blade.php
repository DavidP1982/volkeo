{{-- Detalle de un corte (COR-02). --}}
@php
    $canEdit = auth()->user()->can('update', $settlement);
    $money = fn ($value) => '$'.number_format((float) $value, 2);
@endphp
<x-layouts.app :title="'Corte '.$settlement->folio()">
    <a href="{{ route('settlements.index') }}" class="mb-4 inline-block text-sm font-semibold text-ink-soft hover:text-ink">← Cortes</a>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-extrabold">Corte {{ $settlement->folio() }} · {{ $settlement->payeeName() }}</h1>
        <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $settlement->status->badgeClasses() }}">{{ $settlement->status->label() }}</span>
    </div>

    <x-flash />
    @error('settlement')
        <p class="mb-4 rounded-lg bg-danger/10 px-4 py-3 font-semibold text-danger">{{ $message }}</p>
    @enderror
    @if ($pendingInPeriod > 0)
        <p class="mb-4 rounded-lg bg-warn/15 px-4 py-3 text-sm">Hay {{ $pendingInPeriod }} acarreo(s) de este periodo por validar que no entraron al corte. Si deben pagarse, valídalos, descarta este borrador y genéralo de nuevo.</p>
    @endif
    @if ($settlement->status === App\Domain\Settlements\Enums\SettlementStatus::Cancelled)
        <p class="mb-4 rounded-lg bg-danger/10 px-4 py-3 text-sm text-danger">Descartado el {{ $settlement->cancelled_at?->timezone($timezone)->format('d/m/Y H:i') }}: {{ $settlement->cancel_reason }}. Sus acarreos quedaron libres para otro corte.</p>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line lg:col-span-2">
            <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                <div><dt class="text-ink-soft">{{ $settlement->carrier_id ? 'Transportista' : 'Chofer' }}</dt><dd class="font-semibold">{{ $settlement->payeeName() }}</dd></div>
                <div><dt class="text-ink-soft">Periodo</dt><dd class="font-semibold">{{ $settlement->period_from->format('d/m/Y') }} – {{ $settlement->period_to->format('d/m/Y') }}</dd></div>
                <div><dt class="text-ink-soft">Generó</dt><dd class="font-semibold">{{ $settlement->generator->name }} · {{ $settlement->created_at->timezone($timezone)->format('d/m/Y H:i') }}</dd></div>
                <div><dt class="text-ink-soft">Viajes</dt><dd class="text-lg font-extrabold">{{ number_format($settlement->trips) }}</dd></div>
                <div><dt class="text-ink-soft">Volumen</dt><dd class="text-lg font-extrabold">{{ number_format((float) $settlement->volume, 2) }} m³</dd></div>
                <div><dt class="text-ink-soft">Notas</dt><dd class="font-semibold">{{ $settlement->notes ?? '—' }}</dd></div>
            </dl>
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-ink-soft">Importe bruto</dt><dd class="font-semibold">{{ $money($settlement->gross_amount) }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink-soft">Descuentos</dt><dd class="font-semibold">−{{ $money($settlement->deductions_amount) }}</dd></div>
                <div class="flex justify-between border-t border-line pt-2"><dt class="font-semibold">Neto a pagar</dt><dd class="text-xl font-extrabold">{{ $money($settlement->net_amount) }}</dd></div>
            </dl>
        </section>
    </div>

    <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line">
        <h2 class="mb-3 text-lg font-extrabold">Descuentos</h2>
        @if ($settlement->deductions->isEmpty())
            <p class="mb-3 text-sm text-ink-soft">Sin descuentos.</p>
        @else
            <ul class="mb-4 divide-y divide-line text-sm">
                @foreach ($settlement->deductions as $deduction)
                    <li class="flex items-center justify-between gap-4 py-2">
                        <span>{{ $deduction->concept }} <span class="text-xs text-ink-soft">· {{ $deduction->user->name }}</span></span>
                        <span class="flex items-center gap-4">
                            <span class="font-semibold">−{{ $money($deduction->amount) }}</span>
                            @if ($canEdit)
                                <form method="POST" action="{{ route('settlements.deductions.destroy', [$settlement, $deduction]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm font-semibold text-danger hover:underline">Quitar</button>
                                </form>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($canEdit)
            <form method="POST" action="{{ route('settlements.deductions.store', $settlement) }}" class="grid gap-x-4 sm:grid-cols-[1fr_12rem_auto] sm:items-end">
                @csrf
                <x-field name="concept" label="Concepto" :value="old('concept')" maxlength="120" placeholder="Anticipo, diésel…" required />
                <x-field name="amount" label="Monto (MXN)" :value="old('amount')" inputmode="decimal" required />
                <div class="mb-5"><button type="submit" class="rounded-lg bg-brand px-4 py-2.5 font-semibold text-ink hover:bg-brand-hover">Agregar</button></div>
            </form>
        @endif
    </section>

    <section class="mt-6">
        <h2 class="mb-3 text-lg font-extrabold">Acarreos</h2>
        <x-catalogs.table :head="['Fecha', 'Camión', 'Sitio / ruta', 'Material', 'Volumen', 'Tarifa', 'Cantidad', 'Importe']" :empty="$settlement->lines->isEmpty()">
            @foreach ($settlement->lines as $line)
                <tr class="border-b border-line last:border-0">
                    <td class="px-4 py-3 whitespace-nowrap">{{ $line->haul->occurred_at->timezone($timezone)->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3">{{ $line->haul->truck->economic_number ?? $line->haul->truck_tag ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $line->haul->route?->label() ?? $line->haul->site->name }}</td>
                    <td class="px-4 py-3">{{ $line->haul->material->name ?? '—' }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $line->volume ?? '—' }} m³</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $money($line->unit_price) }} / {{ $line->unit->short() }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ rtrim(rtrim($line->quantity, '0'), '.') }} {{ $line->unit->short() }}</td>
                    <td class="px-4 py-3 font-semibold whitespace-nowrap">{{ $money($line->amount) }}</td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('hauls.show', $line->haul) }}" class="font-semibold text-brand-ink hover:underline">Ver</a></td>
                </tr>
            @endforeach
        </x-catalogs.table>
    </section>

    @if ($canEdit)
        <details class="mt-6 max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line" @if ($errors->has('reason')) open @endif>
            <summary class="cursor-pointer font-semibold text-danger">Descartar borrador</summary>
            <p class="mt-3 text-sm text-ink-soft">El corte queda cancelado en la bitácora y sus acarreos quedan libres para generar otro.</p>
            <form method="POST" action="{{ route('settlements.discard', $settlement) }}" class="mt-4">
                @csrf
                <x-field name="reason" label="Motivo" :value="old('reason')" maxlength="255" required />
                <button type="submit" class="rounded-lg bg-danger px-4 py-2.5 font-semibold text-white">Descartar corte</button>
            </form>
        </details>
    @endif
</x-layouts.app>
