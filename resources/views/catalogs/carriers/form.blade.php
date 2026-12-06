@php
    $editing = $carrier->exists;
    $canEdit = $editing ? auth()->user()->can('update', $carrier) : true;
    $masked = $editing ? $carrier->maskedBankAccount() : null;
@endphp
<x-catalogs.layout :title="$editing ? $carrier->name : 'Nuevo transportista'">
    <x-catalogs.form :action="$editing ? route('catalogs.carriers.update', $carrier) : route('catalogs.carriers.store')" :method="$editing ? 'PUT' : 'POST'" :cancel="route('catalogs.carriers.index')" :readonly="! $canEdit">
        <x-field name="name" label="Nombre comercial" :value="old('name', $carrier->name)" required maxlength="160" />
        <div class="grid gap-x-4 sm:grid-cols-3">
            <div class="sm:col-span-2"><x-field name="legal_name" label="Razón social" :value="old('legal_name', $carrier->legal_name)" maxlength="200" /></div>
            <x-field name="rfc" label="RFC" :value="old('rfc', $carrier->rfc)" maxlength="13" class="uppercase" />
        </div>
        <div class="grid gap-x-4 sm:grid-cols-3">
            <x-field name="contact_name" label="Contacto" :value="old('contact_name', $carrier->contact_name)" maxlength="160" />
            <x-field name="phone" label="Teléfono" type="tel" :value="old('phone', $carrier->phone)" maxlength="13" />
            <x-field name="email" label="Correo" type="email" :value="old('email', $carrier->email)" />
        </div>
        @can('settlements.view')
            <x-field name="bank_account" :label="$masked ? 'CLABE (guardada: '.$masked.'; escribe otra para cambiarla)' : 'CLABE interbancaria (18 dígitos)'" inputmode="numeric" maxlength="18" autocomplete="off" />
        @endcan
        <x-checkbox name="is_active" label="Activo (se ofrece al registrar acarreos)" :checked="old('is_active', $carrier->is_active)" />
    </x-catalogs.form>
</x-catalogs.layout>
