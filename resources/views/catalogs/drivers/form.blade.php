@php
    $editing = $driver->exists;
    $canEdit = $editing ? auth()->user()->can('update', $driver) : true;
@endphp
<x-catalogs.layout :title="$editing ? $driver->name : 'Nuevo chofer'">
    <x-catalogs.form :action="$editing ? route('catalogs.drivers.update', $driver) : route('catalogs.drivers.store')" :method="$editing ? 'PUT' : 'POST'" :cancel="route('catalogs.drivers.index')" :readonly="! $canEdit">
        <x-field name="name" label="Nombre completo" :value="old('name', $driver->name)" required maxlength="160" />
        <x-select name="carrier_id" label="Transportista" :value="old('carrier_id', $driver->carrier_id)" :options="$carriers" placeholder="Sin transportista" />
        <div class="grid gap-x-4 sm:grid-cols-2">
            <x-field name="license_number" label="Número de licencia" :value="old('license_number', $driver->license_number)" maxlength="30" />
            <x-field name="phone" label="Celular" type="tel" :value="old('phone', $driver->phone)" maxlength="13" />
        </div>
        <x-checkbox name="is_active" label="Activo" :checked="old('is_active', $driver->is_active)" />
        <p class="mb-5 text-sm text-ink-soft">El chofer aparece en los cortes. Darle acceso a la plataforma es opcional y se hace con una invitación.</p>
    </x-catalogs.form>
</x-catalogs.layout>
