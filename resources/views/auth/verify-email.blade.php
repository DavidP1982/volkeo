{{-- Aviso para confirmar el correo antes de entrar al panel (COM-01). --}}
<x-layouts.guest title="Confirma tu correo">
    <h1 class="mb-2 text-xl font-extrabold">Confirma tu correo</h1>
    <p class="mb-6 text-sm text-ink-soft">Te enviamos un enlace a <strong>{{ auth()->user()?->email }}</strong>. Ábrelo para entrar a tu panel. Si no lo ves, revisa la carpeta de spam.</p>

    @if (session('status') === 'verification-link-sent')
        <p class="mb-4 rounded-lg bg-ok/10 p-3 text-sm text-ok">Te enviamos un enlace nuevo.</p>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <x-button>Enviar el enlace otra vez</x-button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-6 text-center text-sm">
        @csrf
        <button type="submit" class="font-semibold text-ink-soft hover:text-ink">Cerrar sesión</button>
    </form>
</x-layouts.guest>
