{{-- Panel con los indicadores del periodo (PAN-01). --}}
@php
    $money = fn ($value) => '$'.number_format((float) $value, 2);
    $qty = fn ($value) => number_format((float) $value, 2);
@endphp
<x-layouts.app title="Panel">
    <h1 class="text-2xl font-extrabold">Hola, {{ auth()->user()->name }}</h1>

    @if ($onboarding !== [])
        <section class="mt-4 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line">
            <h2 class="text-lg font-extrabold">Primeros pasos</h2>
            <p class="mb-4 text-sm text-ink-soft">Lo mínimo para empezar a registrar y pagar acarreos.</p>
            <ol class="space-y-3">
                @foreach ($onboarding as $step)
                    <li class="flex items-start gap-3">
                        <span @class(['mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full text-sm font-bold', 'bg-ok text-white' => $step['done'], 'bg-surface ring-1 ring-line' => ! $step['done']])>{{ $step['done'] ? '✓' : $loop->iteration }}</span>
                        <div>
                            @if ($step['done'])
                                <p class="font-semibold text-ink-soft line-through">{{ $step['label'] }}</p>
                            @else
                                <a href="{{ $step['route'] }}" class="font-semibold text-brand-ink hover:underline">{{ $step['label'] }}</a>
                                <p class="text-sm text-ink-soft">{{ $step['help'] }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($summary === null)
        <p class="mt-2 text-ink-soft">Usa la app del checador para registrar acarreos.</p>
    @else
        <form method="GET" action="{{ route('panel') }}" class="mt-4 mb-6 flex flex-wrap items-end gap-x-4">
            <x-field name="from" label="Desde" type="date" :value="$from" />
            <x-field name="to" label="Hasta" type="date" :value="$to" />
            <x-select name="site_id" label="Sitio" :value="$siteId" :options="$sites" placeholder="Todos" />
            <div class="mb-5"><button type="submit" class="rounded-lg bg-ink px-4 py-2.5 font-semibold text-white">Ver</button></div>
        </form>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line">
                <p class="text-sm text-ink-soft">Viajes</p>
                <p class="text-3xl font-extrabold">{{ number_format($summary->trips) }}</p>
                <p class="text-sm text-ink-soft">{{ number_format($summary->validated) }} validados</p>
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line">
                <p class="text-sm text-ink-soft">Volumen</p>
                <p class="text-3xl font-extrabold">{{ $qty($summary->volume) }} <span class="text-lg">m³</span></p>
                @if ((float) $summary->tonnes > 0)
                    <p class="text-sm text-ink-soft">{{ $qty($summary->tonnes) }} t con la densidad de cada material</p>
                @endif
            </div>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line">
                <p class="text-sm text-ink-soft">Camiones activos</p>
                <p class="text-3xl font-extrabold">{{ number_format($summary->activeTrucks) }}</p>
                <p class="text-sm text-ink-soft">con al menos un viaje</p>
            </div>
            <a href="{{ route('hauls.index', ['from' => $from, 'to' => $to, 'status' => 'pending', 'site_id' => $siteId]) }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line hover:ring-brand">
                <p class="text-sm text-ink-soft">Por validar</p>
                <p @class(['text-3xl font-extrabold', 'text-warn' => $summary->pending > 0])>{{ number_format($summary->pending) }}</p>
                <p class="text-sm text-ink-soft">Ver acarreos →</p>
            </a>
        </div>

        @if ($summary->toSettle !== null)
            <h2 class="mt-8 mb-3 text-lg font-extrabold">Importe por pagar</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line">
                    <p class="text-sm text-ink-soft">Acarreos validados del periodo aún sin corte (estimado)</p>
                    <p class="text-3xl font-extrabold">{{ $money($summary->toSettle) }}</p>
                    @if ($summary->withoutRate > 0)
                        <p class="text-sm font-semibold text-warn">{{ number_format($summary->withoutRate) }} acarreo(s) sin tarifa no están sumados.</p>
                    @endif
                </div>
                <a href="{{ route('settlements.index') }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line hover:ring-brand">
                    <p class="text-sm text-ink-soft">En cortes generados y aún no pagados (todos los periodos)</p>
                    <p class="text-3xl font-extrabold">{{ $money($summary->inOpenSettlements) }}</p>
                    <p class="text-sm text-ink-soft">Ver cortes →</p>
                </a>
            </div>
        @endif
    @endif
</x-layouts.app>
