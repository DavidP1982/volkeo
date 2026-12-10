{{-- Alta o edición de un paquete de créditos (MAS-02). --}}
@php
    $editing = $pack->exists;
    $canEdit = auth()->user()->can('platform.manage');
@endphp
<x-layouts.app :title="$editing ? 'Paquete' : 'Nuevo paquete'">
    <h1 class="mb-6 text-2xl font-extrabold">{{ $editing ? $pack->name : 'Nuevo paquete de créditos' }}</h1>

    <x-catalogs.form :action="$editing ? route('platform.catalog.packs.update', $pack) : route('platform.catalog.packs.store')" :method="$editing ? 'PUT' : 'POST'" :cancel="route('platform.catalog.index')" :readonly="! $canEdit">
        <x-field name="name" label="Nombre" :value="old('name', $pack->name)" maxlength="100" required />
        @if ($editing)
            <p class="mb-5 text-sm"><span class="font-semibold">Precio en Stripe:</span> <span class="font-mono">{{ $pack->stripe_price_id }}</span>. No se cambia: para otro precio, crea otro paquete y desactiva este.</p>
        @else
            <x-field name="stripe_price_id" label="Id del precio en Stripe (price_..., pago único)" :value="old('stripe_price_id')" required />
        @endif
        <div class="grid gap-x-4 sm:grid-cols-2">
            <x-field name="price" label="Precio con IVA (MXN), igual al de Stripe" :value="old('price', $pack->price)" inputmode="decimal" required />
            <x-field name="credits" label="Créditos" type="number" :value="old('credits', $pack->credits)" required />
        </div>
        <input type="hidden" name="currency" value="mxn">
        <input type="hidden" name="is_active" value="0">
        <x-checkbox name="is_active" label="Disponible para comprar" :checked="old('is_active', $pack->is_active)" />
    </x-catalogs.form>
</x-layouts.app>
