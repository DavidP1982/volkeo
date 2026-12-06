@php
    $editing = $device->exists;
    $canEdit = $editing ? auth()->user()->can('update', $device) : true;
    $code = session('pairing_code');
@endphp
<x-catalogs.layout :title="$editing ? $device->name : 'Nuevo dispositivo'">
    @if ($editing)
        <section class="mb-6 max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line sm:p-8" aria-labelledby="pairing-title">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 id="pairing-title" class="text-lg font-extrabold">Vinculación</h2>
                <x-capture.device-status :device="$device" />
            </div>

            @if ($device->type === App\Domain\Capture\Enums\DeviceType::App)
                <p class="mb-3 text-sm">En el celular abre <a href="{{ route('checker') }}" class="font-semibold text-brand-ink underline">{{ route('checker') }}</a>, agrégala a la pantalla de inicio y teclea el código.</p>
            @endif
            @if ($code)
                <p class="mb-2 text-sm text-ink-soft">Teclea este código en el dispositivo. Sirve una sola vez y vence en {{ App\Domain\Capture\Support\PairingCode::VALID_HOURS }} horas. No se volverá a mostrar.</p>
                <p class="mb-4 select-all rounded-xl bg-ink px-6 py-4 text-center font-mono text-4xl font-extrabold tracking-widest text-brand" data-pairing-code>{{ $code }}</p>
            @elseif ($device->hasValidPairingCode())
                <p class="mb-4 text-sm text-ink-soft">Hay un código vigente hasta el {{ $device->pairing_expires_at?->timezone($timezone)->format('d/m/Y H:i') }}. Si no lo tienes, genera uno nuevo.</p>
            @endif

            <dl class="mb-4 grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
                <dt class="text-ink-soft">Identificador</dt><dd class="break-all font-mono">{{ $device->uuid }}</dd>
                <dt class="text-ink-soft">Vinculado</dt><dd>{{ $device->paired_at?->timezone($timezone)->format('d/m/Y H:i') ?? '—' }}</dd>
                <dt class="text-ink-soft">Último contacto</dt><dd>{{ $device->last_seen_at?->timezone($timezone)->format('d/m/Y H:i') ?? '—' }}</dd>
                <dt class="text-ink-soft">Versión</dt><dd>{{ $device->app_version ?? '—' }}</dd>
                @if ($device->revoked_at)
                    <dt class="text-ink-soft">Revocado</dt><dd>{{ $device->revoked_at->timezone($timezone)->format('d/m/Y H:i') }}</dd>
                @endif
            </dl>

            @can('pair', $device)
                <div class="flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('catalogs.devices.pairing-code', $device) }}"
                        @if ($device->status === App\Domain\Capture\Enums\DeviceStatus::Active) data-confirm="El dispositivo dejará de funcionar hasta que se vincule con el código nuevo. ¿Continuar?" @endif>
                        @csrf
                        <button type="submit" class="rounded-lg bg-brand px-4 py-2.5 font-semibold text-ink hover:bg-brand-hover">Generar código nuevo</button>
                    </form>
                    @if ($device->status !== App\Domain\Capture\Enums\DeviceStatus::Revoked)
                        <form method="POST" action="{{ route('catalogs.devices.revoke', $device) }}" data-confirm="El dispositivo dejará de registrar acarreos de inmediato. ¿Revocar?">
                            @csrf
                            <button type="submit" class="rounded-lg border border-danger px-4 py-2.5 font-semibold text-danger hover:bg-danger/10">Revocar</button>
                        </form>
                    @endif
                </div>
            @endcan
        </section>
    @endif

    <x-catalogs.form :action="$editing ? route('catalogs.devices.update', $device) : route('catalogs.devices.store')" :method="$editing ? 'PUT' : 'POST'" :cancel="route('catalogs.devices.index')" :readonly="! $canEdit">
        <x-field name="name" label="Nombre" :value="old('name', $device->name)" required maxlength="120" placeholder="Celular checador banco norte" />
        <x-select name="type" label="Tipo" :value="old('type', $device->type?->value)"
            :options="collect($types)->mapWithKeys(fn ($type) => [$type->value => $type->label()])->all()" required />
        <x-select name="site_id" label="Sitio donde trabaja" :value="old('site_id', $device->site_id)" :options="$sites" placeholder="Elige un sitio" required />
        <x-select name="user_id" label="Checador asignado (solo celulares, opcional)" :value="old('user_id', $device->user_id)" :options="$users" placeholder="Sin asignar" />
    </x-catalogs.form>
</x-catalogs.layout>
