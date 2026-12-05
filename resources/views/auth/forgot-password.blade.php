<x-layouts.guest title="Recuperar contraseña">
    <h1 class="mb-2 text-xl font-extrabold">Recuperar contraseña</h1>
    <p class="mb-6 text-sm text-ink-soft">Escribe tu correo y te enviaremos un enlace para crear una contraseña nueva.</p>

    @if (session('status'))
        <p class="mb-4 rounded-lg bg-ok/10 p-3 text-sm text-ok">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-field name="email" label="Correo" type="email" :value="old('email')" required autofocus />
        <x-button>Enviar enlace</x-button>
    </form>

    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="font-semibold text-brand-ink hover:underline">Volver a iniciar sesión</a></p>
</x-layouts.guest>
