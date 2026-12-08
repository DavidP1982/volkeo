<x-layouts.guest title="Iniciar sesión">
    <h1 class="mb-6 text-xl font-extrabold">Iniciar sesión</h1>

    @if (session('status'))
        <p class="mb-4 rounded-lg bg-ok/10 p-3 text-sm text-ok">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-field name="email" label="Correo" type="email" :value="old('email')" required autofocus autocomplete="username" />
        <x-field name="password" label="Contraseña" type="password" required autocomplete="current-password" />

        <label class="mb-6 flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" class="rounded border-line"> Mantener la sesión en este equipo
        </label>

        <x-button>Entrar</x-button>
    </form>

    <p class="mt-6 text-center text-sm">
        <a href="{{ route('password.request') }}" class="font-semibold text-brand-ink hover:underline">¿Olvidaste tu contraseña?</a>
    </p>
    <p class="mt-3 text-center text-sm">¿Tu empresa aún no usa Volkeo? <a href="{{ route('register') }}" class="font-semibold text-brand-ink hover:underline">Crea tu cuenta</a></p>
</x-layouts.guest>
