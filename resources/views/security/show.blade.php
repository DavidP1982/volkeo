<x-layouts.app title="Seguridad">
    <h1 class="mb-6 text-2xl font-extrabold">Seguridad de tu cuenta</h1>

    @if (session('status') === 'two-factor-required')
        <p class="mb-6 rounded-lg bg-warn/10 p-4 text-sm">Tu tipo de usuario requiere verificación en dos pasos. Actívala para continuar.</p>
    @endif

    <section class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line">
        <h2 class="mb-2 text-lg font-semibold">Verificación en dos pasos</h2>

        @if ($user->hasEnabledTwoFactorAuthentication())
            <p class="mb-4 text-sm text-ok">Activa.</p>
            <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}" class="inline">
                @csrf
                <button class="text-sm font-semibold text-brand-ink hover:underline">Generar códigos de recuperación nuevos</button>
            </form>
        @elseif ($user->two_factor_secret)
            <p class="mb-4 text-sm">Escanea este código con tu app autenticadora (Google Authenticator, Microsoft Authenticator o similar) y escribe el código de 6 dígitos.</p>
            <div class="mb-4 inline-block bg-white p-2">{!! $user->twoFactorQrCodeSvg() !!}</div>
            <form method="POST" action="{{ route('two-factor.confirm') }}" class="max-w-xs">
                @csrf
                <x-field name="code" label="Código" inputmode="numeric" autocomplete="one-time-code" />
                <x-button>Confirmar</x-button>
            </form>
        @else
            <p class="mb-4 text-sm text-ink-soft">Protege tu cuenta con un código de tu celular además de tu contraseña.</p>
            <form method="POST" action="{{ route('two-factor.enable') }}" class="max-w-xs">
                @csrf
                <x-button>Activar</x-button>
            </form>
        @endif

        @if ($user->hasEnabledTwoFactorAuthentication() && session('status') === 'two-factor-authentication-confirmed')
            <div class="mt-6">
                <p class="mb-2 text-sm font-medium">Guarda estos códigos de recuperación en un lugar seguro. Cada uno sirve una sola vez:</p>
                <ul class="grid grid-cols-2 gap-1 font-mono text-sm">
                    @foreach ($user->recoveryCodes() as $code)
                        <li>{{ $code }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
</x-layouts.app>
