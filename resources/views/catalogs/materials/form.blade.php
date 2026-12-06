@php
    $editing = $material->exists;
    $canEdit = $editing ? auth()->user()->can('update', $material) : true;
@endphp
<x-catalogs.layout :title="$editing ? $material->name : 'Nuevo material'">
    <x-catalogs.form :action="$editing ? route('catalogs.materials.update', $material) : route('catalogs.materials.store')" :method="$editing ? 'PUT' : 'POST'" :cancel="route('catalogs.materials.index')" :readonly="! $canEdit">
        <x-field name="name" label="Nombre" :value="old('name', $material->name)" required maxlength="160" />
        <x-select name="unit" label="Unidad de medida" :value="old('unit', $material->unit?->value)"
            :options="collect($units)->mapWithKeys(fn ($unit) => [$unit->value => $unit->label()])->all()" required />
        <x-field name="density" label="Densidad en t/m³ (opcional, para convertir unidades)" :value="old('density', $material->density)" inputmode="decimal" />
        <x-checkbox name="is_active" label="Activo (se ofrece al registrar acarreos)" :checked="old('is_active', $material->is_active)" />
    </x-catalogs.form>
</x-catalogs.layout>
