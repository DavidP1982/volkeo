@php
    $editing = $site->exists;
    $canEdit = $editing ? auth()->user()->can('update', $site) : true;
@endphp
<x-catalogs.layout :title="$editing ? $site->name : 'Nuevo sitio'">
    <x-catalogs.form :action="$editing ? route('catalogs.sites.update', $site) : route('catalogs.sites.store')" :method="$editing ? 'PUT' : 'POST'" :cancel="route('catalogs.sites.index')" :readonly="! $canEdit">
        <x-select name="type" label="Tipo de sitio" :value="old('type', $site->type?->value)" placeholder="Elige un tipo"
            :options="collect($types)->mapWithKeys(fn ($type) => [$type->value => $type->label()])->all()" required />
        <x-field name="name" label="Nombre" :value="old('name', $site->name)" required maxlength="160" />
        <x-field name="address" label="Domicilio" :value="old('address', $site->address)" maxlength="255" />
        <div class="grid gap-x-4 sm:grid-cols-3">
            <x-field name="postal_code" label="Código postal" :value="old('postal_code', $site->postal_code)" inputmode="numeric" maxlength="5" />
            <x-field name="city" label="Ciudad o municipio" :value="old('city', $site->city)" maxlength="120" />
            <x-field name="state" label="Estado" :value="old('state', $site->state)" maxlength="120" />
        </div>
        <div class="mb-5">
            <div class="mb-1 flex items-center justify-between gap-4">
                <span class="text-sm font-semibold">Geocerca (opcional)</span>
                @if ($canEdit)
                    <button type="button" data-geofence-locate class="text-sm font-semibold text-brand-ink hover:underline">Ir a mi ubicación</button>
                @endif
            </div>
            <p class="mb-2 text-sm text-ink-soft">Dibuja el contorno del sitio con el botón del polígono. Sirve para avisar si un acarreo se registra fuera del sitio.</p>
            <input type="hidden" id="geofence" name="geofence" value="{{ old('geofence', $site->geofence ? json_encode($site->geofence) : '') }}">
            <div data-geofence-map data-input="geofence" data-readonly="{{ $canEdit ? '0' : '1' }}" class="h-80 rounded-lg ring-1 ring-line" role="application" aria-label="Mapa para dibujar la geocerca"></div>
            @error('geofence')
                <p class="mt-1 text-sm text-danger">{{ $message }}</p>
            @enderror
            @if ($errors->has('geofence.*'))
                <p class="mt-1 text-sm text-danger">La geocerca no es válida. Vuelve a dibujarla.</p>
            @endif
        </div>
        <x-checkbox name="is_active" label="Activo (se ofrece al registrar acarreos)" :checked="old('is_active', $site->is_active)" />
    </x-catalogs.form>

    @if ($editing)
        <section class="mt-10 max-w-2xl">
            <h2 class="mb-1 text-xl">Frentes</h2>
            <p class="mb-4 text-sm text-ink-soft">Zonas de carga o descarga dentro del sitio, por ejemplo "Tajo norte" o "Plataforma 2".</p>

            <div class="rounded-2xl bg-white shadow-sm ring-1 ring-line">
                @forelse ($site->faces as $face)
                    <form method="POST" action="{{ route('catalogs.faces.update', $face) }}" class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-3 last:border-0">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="face_name" value="{{ $face->name }}">
                        <span class="flex-1 font-semibold">{{ $face->name }}</span>
                        <x-status-badge :active="$face->is_active" />
                        @if ($canEdit)
                            @unless ($face->is_active)
                                <input type="hidden" name="is_active" value="1">
                            @endunless
                            <button type="submit" class="text-sm font-semibold text-brand-ink hover:underline">{{ $face->is_active ? 'Desactivar' : 'Activar' }}</button>
                        @endif
                    </form>
                @empty
                    <p class="px-4 py-6 text-center text-sm text-ink-soft">Este sitio aún no tiene frentes.</p>
                @endforelse
            </div>

            @if ($canEdit)
                <form method="POST" action="{{ route('catalogs.faces.store', $site) }}" class="mt-4 flex items-start gap-3">
                    @csrf
                    <input type="hidden" name="is_active" value="1">
                    <div class="flex-1">
                        <label for="face_name" class="sr-only">Nombre del frente</label>
                        <input id="face_name" name="face_name" value="{{ old('face_name') }}" placeholder="Nombre del frente nuevo" maxlength="160" required
                            class="block w-full rounded-lg border border-line bg-white px-3 py-2 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">
                        @error('face_name')
                            <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="rounded-lg border border-ink px-4 py-2 font-semibold hover:bg-ink hover:text-white">Agregar frente</button>
                </form>
            @endif
        </section>
    @endif
</x-catalogs.layout>
