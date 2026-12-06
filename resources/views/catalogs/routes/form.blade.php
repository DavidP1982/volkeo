@php
    $editing = $haulRoute->exists;
    $canEdit = $editing ? auth()->user()->can('update', $haulRoute) : true;
@endphp
<x-catalogs.layout :title="$editing ? $haulRoute->label() : 'Nueva ruta'">
    @if (count($sites) < 2)
        <p class="mb-6 rounded-lg bg-warn/10 p-4 text-sm">Necesitas al menos dos sitios activos para crear una ruta. <a href="{{ route('catalogs.sites.create') }}" class="font-semibold text-brand-ink hover:underline">Crear un sitio</a></p>
    @endif
    <x-catalogs.form :action="$editing ? route('catalogs.routes.update', $haulRoute) : route('catalogs.routes.store')" :method="$editing ? 'PUT' : 'POST'" :cancel="route('catalogs.routes.index')" :readonly="! $canEdit">
        <div class="grid gap-x-4 sm:grid-cols-2">
            <x-select name="origin_site_id" label="Origen (donde se carga)" :value="old('origin_site_id', $haulRoute->origin_site_id)" :options="$sites" placeholder="Elige el origen" required />
            <x-select name="destination_site_id" label="Destino (donde se descarga)" :value="old('destination_site_id', $haulRoute->destination_site_id)" :options="$sites" placeholder="Elige el destino" required />
        </div>
        <x-field name="distance_km" label="Distancia en km (opcional)" :value="old('distance_km', $haulRoute->distance_km)" inputmode="decimal" />
        <x-checkbox name="is_active" label="Activa" :checked="old('is_active', $haulRoute->is_active)" />
    </x-catalogs.form>
</x-catalogs.layout>
