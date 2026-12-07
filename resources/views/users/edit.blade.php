{{-- Roles y sitios de un usuario (ROL-03). --}}
<x-layouts.app :title="$member->name">
    <h1 class="mb-1 text-2xl font-extrabold">{{ $member->name }}</h1>
    <p class="mb-6 text-ink-soft">{{ $member->email }}</p>

    <x-flash />

    <form method="POST" action="{{ route('users.update', $member->id) }}" class="max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line sm:p-8">
        @csrf
        @method('PUT')

        @php $selectedRoles = (array) old('roles', $memberRoles); @endphp
        <fieldset class="mb-5">
            <legend class="mb-2 text-sm font-semibold">Roles</legend>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($roles as $role)
                    <label class="flex items-center gap-3 rounded-lg border border-line px-3 py-2 text-sm">
                        <input type="checkbox" name="roles[]" value="{{ $role->value }}" @checked(in_array($role->value, $selectedRoles, true))
                            class="size-5 rounded border-line text-brand focus:ring-brand/40">
                        {{ $role->label() }}
                    </label>
                @endforeach
            </div>
            @error('roles')
                <p class="mt-1 text-sm text-danger">{{ $message }}</p>
            @enderror
        </fieldset>

        @include('users._sites', ['sites' => $sites, 'selected' => array_map('intval', (array) old('site_ids', $memberSites))])

        <div class="flex items-center gap-4">
            <button type="submit" class="rounded-lg bg-brand px-6 py-3 font-semibold text-ink hover:bg-brand-hover">Guardar</button>
            <a href="{{ route('users.index') }}" class="font-semibold text-ink-soft hover:text-ink">Cancelar</a>
        </div>
    </form>

    <form method="POST" action="{{ route('users.portal', $member->id) }}" class="mt-6 max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line sm:p-8">
        @csrf
        @method('PUT')
        <h2 class="mb-1 text-lg font-extrabold">Portal del transportista o chofer</h2>
        <p class="mb-5 text-sm text-ink-soft">Con el rol Transportista, el usuario ve los acarreos y los cortes autorizados o pagados del transportista que elijas aquí. Con el rol Chofer, los del chofer. Sin elegir, no ve ninguno.</p>

        <x-select name="carrier_id" label="Transportista" :value="old('carrier_id', $memberCarrier)" :options="$carriers" placeholder="Ninguno" />
        <x-select name="driver_id" label="Chofer" :value="old('driver_id', $memberDriver)" :options="$drivers" placeholder="Ninguno" />

        <button type="submit" class="rounded-lg bg-brand px-6 py-3 font-semibold text-ink hover:bg-brand-hover">Guardar portal</button>
    </form>
</x-layouts.app>
