@php
    $canReview = auth()->user()->can('review', $haul);
    $fmt = fn ($date) => $date?->timezone($timezone)->format('d/m/Y H:i:s');
@endphp
<x-layouts.app :title="'Acarreo '.$haul->id">
    <a href="{{ route('hauls.index') }}" class="mb-4 inline-block text-sm font-semibold text-ink-soft hover:text-ink">← Acarreos</a>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-extrabold">{{ $haul->truck?->economic_number ?? $haul->truck_tag ?? 'Sin camión' }} · {{ $fmt($haul->occurred_at) }}</h1>
        <x-hauls.status :status="$haul->status" />
        <x-hauls.flags :flags="$haul->flags" />
        @if ($haul->settlement_id)
            @can('viewAny', App\Domain\Settlements\Models\Settlement::class)
                <a href="{{ route('settlements.show', $haul->settlement_id) }}" class="rounded-full bg-ink px-2 py-0.5 text-xs font-semibold text-white hover:underline">En corte</a>
            @else
                <span class="rounded-full bg-ink px-2 py-0.5 text-xs font-semibold text-white">En corte</span>
            @endcan
        @endif
    </div>

    <x-flash />
    @error('haul')
        <p class="mb-4 rounded-lg bg-danger/10 px-4 py-3 font-semibold text-danger">{{ $message }}</p>
    @enderror

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line lg:col-span-2">
            <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                <div><dt class="text-ink-soft">Camión</dt><dd class="font-semibold">{{ $haul->truck ? $haul->truck->economic_number.' · '.$haul->truck->plate : ($haul->truck_tag ? 'Tag '.$haul->truck_tag : '—') }}</dd></div>
                <div><dt class="text-ink-soft">Transportista</dt><dd class="font-semibold">{{ $haul->carrier?->name ?? '—' }}</dd></div>
                <div><dt class="text-ink-soft">Chofer</dt><dd class="font-semibold">{{ $haul->driver?->name ?? '—' }}</dd></div>
                <div><dt class="text-ink-soft">Material</dt><dd class="font-semibold">{{ $haul->material?->name ?? '—' }}</dd></div>
                <div><dt class="text-ink-soft">Llenado</dt><dd class="font-semibold">{{ $haul->fill_percentage }} %</dd></div>
                <div><dt class="text-ink-soft">Volumen</dt><dd class="text-lg font-extrabold">{{ $haul->volume ?? '—' }} m³</dd></div>
                @if ($canSeeRates)
                    <div><dt class="text-ink-soft">Tarifa</dt><dd class="font-semibold">
                        @if ($quote)
                            ${{ number_format((float) $quote->rate->price, 2) }} / {{ $quote->rate->unit->short() }}
                        @else
                            <span class="text-warn">Sin tarifa</span>
                        @endif
                    </dd></div>
                    <div><dt class="text-ink-soft">Importe estimado</dt><dd class="text-lg font-extrabold">
                        @if ($quote?->amount !== null)
                            ${{ number_format((float) $quote->amount, 2) }}
                        @elseif ($quote)
                            <span class="text-sm font-semibold text-warn">{{ $quote->problem }}</span>
                        @else
                            —
                        @endif
                    </dd></div>
                @endif
                <div><dt class="text-ink-soft">Capacidad al registrar</dt><dd class="font-semibold">{{ $haul->capacity ?? '—' }} m³</dd></div>
                <div><dt class="text-ink-soft">Sitio</dt><dd class="font-semibold">{{ $haul->site->name }}</dd></div>
                <div><dt class="text-ink-soft">Ruta</dt><dd class="font-semibold">{{ $haul->route?->label() ?? '—' }}</dd></div>
                <div><dt class="text-ink-soft">Sentido</dt><dd class="font-semibold">{{ $haul->direction?->label() ?? '—' }}</dd></div>
                <div><dt class="text-ink-soft">Origen</dt><dd class="font-semibold">{{ $haul->source->label() }}{{ $haul->device ? ' · '.$haul->device->name : '' }}</dd></div>
                <div><dt class="text-ink-soft">Checador</dt><dd class="font-semibold">{{ $haul->user?->name ?? '—' }}</dd></div>
                <div><dt class="text-ink-soft">Recibido</dt><dd class="font-semibold">{{ $fmt($haul->created_at) }}</dd></div>
                <div><dt class="text-ink-soft">Ubicación</dt><dd class="font-semibold">
                    @if ($haul->latitude !== null)
                        {{ $haul->latitude }}, {{ $haul->longitude }}{{ $haul->location_accuracy ? ' (±'.$haul->location_accuracy.' m)' : '' }}
                    @else
                        —
                    @endif
                </dd></div>
                @if ($haul->notes)
                    <div class="col-span-full"><dt class="text-ink-soft">Notas</dt><dd>{{ $haul->notes }}</dd></div>
                @endif
            </dl>

            @if ($haul->latitude !== null)
                <div class="mt-6 h-72 overflow-hidden rounded-xl ring-1 ring-line"
                    data-haul-map
                    data-lat="{{ $haul->latitude }}" data-lng="{{ $haul->longitude }}"
                    data-geofence='@json($haul->site->geofence)'></div>
            @endif
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line">
            <h2 class="mb-3 font-extrabold">Fotos</h2>
            @forelse ($haul->photos as $photo)
                <a href="{{ $photo->temporaryUrl() }}" target="_blank" rel="noopener" class="mb-3 block">
                    <img src="{{ $photo->temporaryUrl() }}" alt="Foto del acarreo" class="w-full rounded-xl object-cover">
                </a>
            @empty
                <p class="text-sm text-ink-soft">Sin foto.</p>
            @endforelse
        </section>
    </div>

    @if ($canReview)
        <section class="mt-6 grid gap-6 lg:grid-cols-3">
            <form method="POST" action="{{ route('hauls.validate', $haul) }}" class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line">
                @csrf
                <h2 class="mb-3 font-extrabold">Validar</h2>
                <p class="mb-4 text-sm text-ink-soft">Confirma que el viaje es correcto y puede entrar al corte.</p>
                <button type="submit" @disabled($haul->status === App\Domain\Hauls\Enums\HaulStatus::Validated) class="rounded-lg bg-ok px-5 py-2.5 font-semibold text-white disabled:opacity-40">Validar</button>
            </form>

            <form method="POST" action="{{ route('hauls.reject', $haul) }}" class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line">
                @csrf
                <h2 class="mb-3 font-extrabold">Rechazar</h2>
                <x-field name="reason" label="Motivo" :value="old('reason')" required minlength="5" maxlength="500" placeholder="Viaje duplicado, camión equivocado…" />
                <button type="submit" class="rounded-lg border border-danger px-5 py-2.5 font-semibold text-danger hover:bg-danger/10">Rechazar</button>
            </form>

            <details class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line" @if ($errors->hasAny(['truck_id', 'material_id', 'fill_percentage', 'route_id', 'direction', 'correction_reason'])) open @endif>
                <summary class="cursor-pointer font-extrabold">Corregir datos</summary>
                <form method="POST" action="{{ route('hauls.correct', $haul) }}" class="mt-4">
                    @csrf
                    <x-select name="truck_id" label="Camión" :value="old('truck_id', $haul->truck_id)" :options="$trucks" placeholder="Elige un camión" required />
                    <x-select name="material_id" label="Material" :value="old('material_id', $haul->material_id)" :options="$materials" placeholder="Elige un material" required />
                    <x-field name="fill_percentage" label="Llenado (%)" :value="old('fill_percentage', $haul->fill_percentage)" inputmode="decimal" required />
                    <x-select name="route_id" label="Ruta" :value="old('route_id', $haul->route_id)" :options="$routes" placeholder="Sin ruta" />
                    <x-select name="direction" label="Sentido" :value="old('direction', $haul->direction?->value)" :options="$directions" placeholder="Sin sentido" />
                    <x-field name="correction_reason" label="Motivo de la corrección" :value="old('correction_reason')" required minlength="5" maxlength="500" />
                    <button type="submit" class="rounded-lg bg-brand px-5 py-2.5 font-semibold text-ink hover:bg-brand-hover">Guardar corrección</button>
                </form>
            </details>
        </section>
    @endif

    <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line">
        <h2 class="mb-4 font-extrabold">Historial</h2>
        <ol class="space-y-4 border-l-2 border-line pl-5">
            @foreach ($haul->events as $event)
                <li class="relative">
                    <span class="absolute -left-[27px] top-1 size-3 rounded-full bg-brand"></span>
                    <p class="font-semibold">{{ $event->label() }} <span class="font-normal text-ink-soft">· {{ $fmt($event->created_at) }} · {{ $event->user?->name ?? ($event->device_id ? 'Dispositivo' : 'Sistema') }}</span></p>
                    @if ($event->reason)
                        <p class="text-sm">Motivo: {{ $event->reason }}</p>
                    @endif
                    @if ($event->action === App\Domain\Hauls\Models\HaulEvent::CORRECTED)
                        <ul class="mt-1 text-sm text-ink-soft">
                            @foreach ($event->after ?? [] as $field => $value)
                                <li><span class="font-mono">{{ $field }}</span>: {{ json_encode($event->before[$field] ?? null, JSON_UNESCAPED_UNICODE) }} → {{ json_encode($value, JSON_UNESCAPED_UNICODE) }}</li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
</x-layouts.app>
