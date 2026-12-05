<x-layouts.guest title="Crear usuario">
    <h1 class="mb-2 text-xl font-extrabold">Hola, {{ $invitation->name }}</h1>
    <p class="mb-6 text-sm text-ink-soft">{{ $invitation->tenant->name }} te invitó a Volkeo. Elige tu contraseña para entrar con <strong>{{ $invitation->email }}</strong>.</p>

    <form method="POST" action="{{ route('invitations.store', $token) }}">
        @csrf
        <x-field name="password" label="Contraseña (mínimo 12 caracteres)" type="password" required autofocus autocomplete="new-password" />
        <x-field name="password_confirmation" label="Confirma la contraseña" type="password" required autocomplete="new-password" />
        <x-button>Crear mi usuario</x-button>
    </form>
</x-layouts.guest>
