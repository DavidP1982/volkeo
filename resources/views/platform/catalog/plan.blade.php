{{-- Alta o edición de un plan (MAS-02). --}}
@php
    $editing = $plan->exists;
    $canEdit = auth()->user()->can('platform.manage');
@endphp
<x-layouts.app :title="$editing ? 'Plan' : 'Nuevo plan'">
    <h1 class="mb-6 text-2xl font-extrabold">{{ $editing ? $plan->name : 'Nuevo plan' }}</h1>

    <x-catalogs.form :action="$editing ? route('platform.catalog.plans.update', $plan) : route('platform.catalog.plans.store')" :method="$editing ? 'PUT' : 'POST'" :cancel="route('platform.catalog.index')" :readonly="! $canEdit">
        <x-field name="name" label="Nombre" :value="old('name', $plan->name)" maxlength="100" required />
        @if ($editing)
            <p class="mb-5 text-sm"><span class="font-semibold">Precio en Stripe:</span> <span class="font-mono">{{ $plan->stripe_price_id }}</span>. No se cambia: para otro precio, crea otro plan y desactiva este.</p>
        @else
            <x-field name="stripe_price_id" label="Id del precio en Stripe (price_...)" :value="old('stripe_price_id')" required />
        @endif
        <div class="grid gap-x-4 sm:grid-cols-2">
            <x-field name="price" label="Precio con IVA (MXN), igual al de Stripe" :value="old('price', $plan->price)" inputmode="decimal" required />
            <x-select name="interval" label="Periodo" :value="old('interval', $plan->interval)" :options="['month' => 'Mensual', 'year' => 'Anual']" />
            <x-field name="hauls_included" label="Acarreos incluidos al mes" type="number" :value="old('hauls_included', $plan->hauls_included)" required />
        </div>
        <input type="hidden" name="currency" value="mxn">
        <input type="hidden" name="is_active" value="0">
        <x-checkbox name="is_active" label="Disponible para contratar" :checked="old('is_active', $plan->is_active)" />
    </x-catalogs.form>
</x-layouts.app>
