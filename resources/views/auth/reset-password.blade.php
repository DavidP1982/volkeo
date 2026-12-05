<x-layouts.guest title="Nueva contraseña">
    <h1 class="mb-6 text-xl font-extrabold">Crea tu nueva contraseña</h1>

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field name="email" label="Correo" type="email" :value="old('email', $request->email)" required />
        <x-field name="password" label="Contraseña nueva (mínimo 12 caracteres)" type="password" required autocomplete="new-password" />
        <x-field name="password_confirmation" label="Confirma la contraseña" type="password" required autocomplete="new-password" />
        <x-button>Guardar contraseña</x-button>
    </form>
</x-layouts.guest>
