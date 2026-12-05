<x-layouts.guest title="Confirma tu contraseña">
    <h1 class="mb-2 text-xl font-extrabold">Confirma tu contraseña</h1>
    <p class="mb-6 text-sm text-ink-soft">Por seguridad, confirma tu contraseña antes de continuar.</p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <x-field name="password" label="Contraseña" type="password" required autofocus autocomplete="current-password" />
        <x-button>Confirmar</x-button>
    </form>
</x-layouts.guest>
