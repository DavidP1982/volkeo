{{-- Invitar a una persona (ACC-05) con su rol y sitios (ROL-03). --}}
<x-layouts.app title="Invitar usuario">
    <h1 class="mb-6 text-2xl font-extrabold">Invitar usuario</h1>

    <form method="POST" action="{{ route('users.store') }}" class="max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line sm:p-8">
        @csrf
        <x-field name="name" label="Nombre" :value="old('name')" required maxlength="160" />
        <x-field name="email" type="email" label="Correo" :value="old('email')" required maxlength="255" />
        <x-select name="role" label="Rol" :value="old('role')" placeholder="Elige un rol" required
            :options="collect($roles)->mapWithKeys(fn ($role) => [$role->value => $role->label()])->all()" />

        @include('users._sites', ['sites' => $sites, 'selected' => array_map('intval', (array) old('site_ids', []))])

        <p class="mb-5 text-sm text-ink-soft">Le llegará un correo con un enlace para crear su contraseña. El enlace vence en {{ \App\Domain\Identity\Models\UserInvitation::VALID_HOURS }} horas.</p>

        <div class="flex items-center gap-4">
            <button type="submit" class="rounded-lg bg-brand px-6 py-3 font-semibold text-ink hover:bg-brand-hover">Enviar invitación</button>
            <a href="{{ route('users.index') }}" class="font-semibold text-ink-soft hover:text-ink">Cancelar</a>
        </div>
    </form>
</x-layouts.app>
