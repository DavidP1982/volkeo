{{-- Registro en línea de un cliente nuevo (COM-01). --}}
<x-layouts.guest title="Crea tu cuenta">
    <h1 class="mb-2 text-xl font-extrabold">Crea tu cuenta</h1>
    <p class="mb-6 text-sm text-ink-soft">Prueba Volkeo gratis {{ $trialDays }} días o {{ number_format($trialHauls) }} acarreos, lo que ocurra primero. No pedimos tarjeta.</p>

    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <x-field name="company" label="Empresa" :value="old('company')" required autofocus maxlength="160" autocomplete="organization" />
        <x-field name="name" label="Tu nombre" :value="old('name')" required maxlength="255" autocomplete="name" />
        <x-field name="email" label="Correo" type="email" :value="old('email')" required autocomplete="email" />
        <x-field name="password" label="Contraseña (mínimo 12 caracteres)" type="password" required autocomplete="new-password" />
        <x-field name="password_confirmation" label="Confirma la contraseña" type="password" required autocomplete="new-password" />

        <label class="mb-1 flex items-start gap-2 text-sm">
            <input type="checkbox" name="terms" value="1" @checked(old('terms')) class="mt-0.5 rounded border-line"> Acepto los términos de uso y el aviso de privacidad de Volkeo.
        </label>
        @error('terms')
            <p class="mb-4 text-sm text-danger">{{ $message }}</p>
        @enderror

        <x-button class="mt-5">Crear cuenta</x-button>
    </form>

    <p class="mt-6 text-center text-sm">¿Ya tienes cuenta? <a href="{{ route('login') }}" class="font-semibold text-brand-ink hover:underline">Inicia sesión</a></p>
</x-layouts.guest>
