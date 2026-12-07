{{-- Generar un corte (COR-02). --}}
@php($payee = old('payee', 'carrier'))
<x-layouts.app title="Generar corte">
    <a href="{{ route('settlements.index') }}" class="mb-4 inline-block text-sm font-semibold text-ink-soft hover:text-ink">← Cortes</a>
    <h1 class="mb-6 text-2xl font-extrabold">Generar corte</h1>

    <x-catalogs.form :action="route('settlements.store')" :cancel="route('settlements.index')">
        <p class="mb-5 text-sm text-ink-soft">Entran los acarreos validados del periodo que aún no están en otro corte. Si a alguno le falta tarifa, el corte no se genera y te decimos cuál.</p>

        <fieldset class="mb-5">
            <legend class="mb-2 text-sm font-semibold">Pago a</legend>
            <div class="flex gap-6">
                <label class="flex items-center gap-2"><input type="radio" name="payee" value="carrier" @checked($payee === 'carrier') class="text-brand focus:ring-brand"> Transportista</label>
                <label class="flex items-center gap-2"><input type="radio" name="payee" value="driver" @checked($payee === 'driver') class="text-brand focus:ring-brand"> Chofer</label>
            </div>
            @error('payee')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
        </fieldset>

        <div class="grid gap-x-4 sm:grid-cols-2">
            <x-select name="carrier_id" label="Transportista" :value="old('carrier_id')" :options="$carriers" placeholder="Elige uno" />
            <x-select name="driver_id" label="Chofer (si el pago es por chofer)" :value="old('driver_id')" :options="$drivers" placeholder="Elige uno" />
            <x-field name="period_from" type="date" label="Desde" :value="old('period_from', $from)" required />
            <x-field name="period_to" type="date" label="Hasta (incluido)" :value="old('period_to', $to)" required />
        </div>

        <x-field name="notes" label="Notas (opcional)" :value="old('notes')" maxlength="500" />
    </x-catalogs.form>
</x-layouts.app>
