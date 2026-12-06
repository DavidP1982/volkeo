<x-layouts.guest title="Verificación en dos pasos">
    <h1 class="mb-2 text-xl font-extrabold">Verificación en dos pasos</h1>
    <p class="mb-6 text-sm text-ink-soft">Escribe el código de 6 dígitos de tu app autenticadora. Si perdiste tu celular, usa uno de tus códigos de recuperación.</p>

    <form method="POST" action="{{ route('two-factor.login') }}">
        @csrf
        <x-field name="code" label="Código de la app" inputmode="numeric" autocomplete="one-time-code" autofocus />
        <x-field name="recovery_code" label="O código de recuperación" autocomplete="off" />
        <x-button>Verificar</x-button>
    </form>
</x-layouts.guest>
