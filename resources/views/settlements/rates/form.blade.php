{{-- Alta o edición de una tarifa (COR-01). --}}
@php
    $editing = $rate->exists;
    $canEdit = $editing ? auth()->user()->can('update', $rate) : true;
@endphp
<x-layouts.app :title="$editing ? 'Tarifa' : 'Nueva tarifa'">
    <h1 class="mb-6 text-2xl font-extrabold">{{ $editing ? 'Tarifa' : 'Nueva tarifa' }}</h1>

    <x-catalogs.form :action="$editing ? route('rates.update', $rate) : route('rates.store')" :method="$editing ? 'PUT' : 'POST'" :cancel="route('rates.index')" :readonly="! $canEdit">
        <p class="mb-5 text-sm text-ink-soft">Deja vacío lo que no limite la tarifa. Por ejemplo, solo la ruta para cobrar igual a todos los transportistas en esa ruta.</p>

        <x-select name="route_id" label="Ruta" :value="old('route_id', $rate->route_id)" :options="$routes" placeholder="Cualquiera" />
        <x-select name="site_id" label="Sitio" :value="old('site_id', $rate->site_id)" :options="$sites" placeholder="Cualquiera" />
        <x-select name="carrier_id" label="Transportista" :value="old('carrier_id', $rate->carrier_id)" :options="$carriers" placeholder="Cualquiera" />
        <x-select name="material_id" label="Material" :value="old('material_id', $rate->material_id)" :options="$materials" placeholder="Cualquiera" />

        <div class="grid gap-x-4 sm:grid-cols-2">
            <x-select name="unit" label="Forma de cobro" :value="old('unit', $rate->unit?->value)" :options="$units" required />
            <x-field name="price" label="Precio en pesos (MXN)" :value="old('price', $rate->price)" inputmode="decimal" required />
            <x-field name="valid_from" type="date" label="Vigente desde" :value="old('valid_from', $rate->valid_from?->toDateString())" required />
            <x-field name="valid_to" type="date" label="Vigente hasta (opcional)" :value="old('valid_to', $rate->valid_to?->toDateString())" />
        </div>

        <p class="mb-5 text-sm text-ink-soft">Por tonelada usa la densidad del material; por km, la distancia de la ruta del acarreo. Para cambiar un precio a partir de una fecha, pon fin a esta tarifa y crea otra.</p>

        <x-field name="notes" label="Notas (opcional)" :value="old('notes', $rate->notes)" maxlength="255" />
        <x-checkbox name="is_active" label="Activa" :checked="old('is_active', $rate->is_active)" />
    </x-catalogs.form>
</x-layouts.app>
