@php
    $editing = $truck->exists;
    $canEdit = $editing ? auth()->user()->can('update', $truck) : true;
    $photoUrl = $editing ? $truck->photoUrl() : null;
@endphp
<x-catalogs.layout :title="$editing ? 'Camión '.$truck->economic_number : 'Nuevo camión'">
    <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
        <x-catalogs.form :action="$editing ? route('catalogs.trucks.update', $truck) : route('catalogs.trucks.store')" :method="$editing ? 'PUT' : 'POST'" :cancel="route('catalogs.trucks.index')" :readonly="! $canEdit" files>
            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-field name="economic_number" label="Número económico" :value="old('economic_number', $truck->economic_number)" required maxlength="30" />
                <x-field name="plate" label="Placa" :value="old('plate', $truck->plate)" required maxlength="12" class="uppercase" />
            </div>
            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-field name="capacity" label="Capacidad (m³)" :value="old('capacity', $truck->capacity)" required inputmode="decimal" />
                <x-field name="capacity_adjustment" label="Ajuste de capacidad (m³, puede ser negativo)" :value="old('capacity_adjustment', $truck->capacity_adjustment)" inputmode="decimal" />
            </div>
            <x-field name="tag" label="Tag RFID (lo lee el arco)" :value="old('tag', $truck->tag)" maxlength="40" class="uppercase" />
            <x-select name="carrier_id" label="Transportista" :value="old('carrier_id', $truck->carrier_id)" :options="$carriers" placeholder="Sin transportista" />
            <div class="grid gap-x-4 sm:grid-cols-2">
                <x-select name="driver_id" label="Chofer habitual" :value="old('driver_id', $truck->driver_id)" :options="$drivers" placeholder="Sin chofer habitual" />
                <x-select name="material_id" label="Material habitual" :value="old('material_id', $truck->material_id)" :options="$materials" placeholder="Sin material habitual" />
            </div>
            <div class="mb-5">
                <label for="photo" class="mb-1 block text-sm font-semibold">{{ $photoUrl ? 'Reemplazar foto' : 'Foto del camión' }} (JPG, PNG o WebP, máximo 5 MB)</label>
                <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" capture="environment"
                    class="block w-full text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-ink file:px-4 file:py-2 file:font-semibold file:text-white">
                @error('photo')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>
            <x-checkbox name="is_active" label="Activo (se ofrece al registrar acarreos)" :checked="old('is_active', $truck->is_active)" />
        </x-catalogs.form>

        @if ($editing)
            <aside class="w-full max-w-xs space-y-6">
                @if ($photoUrl)
                    <img src="{{ $photoUrl }}" alt="Foto del camión {{ $truck->economic_number }}" class="w-full rounded-2xl object-cover shadow-sm ring-1 ring-line">
                @endif
                <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line">
                    <h2 class="mb-2 text-lg">Código QR</h2>
                    <p class="mb-4 text-sm text-ink-soft">El checador lo escanea para identificar el camión. Está firmado: no se puede falsificar.</p>
                    <a href="{{ route('catalogs.trucks.qr', $truck) }}" class="mb-4 block rounded-lg bg-ink px-4 py-2.5 text-center font-semibold text-white hover:bg-ink/90">Imprimir QR</a>
                    @if ($canEdit)
                        <form method="POST" action="{{ route('catalogs.trucks.qr.regenerate', $truck) }}">
                            @csrf
                            <button type="submit" class="text-sm font-semibold text-danger hover:underline">Generar QR nuevo e invalidar el actual</button>
                        </form>
                    @endif
                </div>
            </aside>
        @endif
    </div>
</x-catalogs.layout>
