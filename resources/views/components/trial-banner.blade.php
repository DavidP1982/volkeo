{{-- Aviso de la prueba gratuita (COM-02): cuánto queda o que ya terminó. --}}
@php
    $tenant = app(App\Support\Tenancy\TenantContext::class)->get();
    $trial = $tenant ? App\Domain\Tenants\Support\TrialStatus::for($tenant) : null;
@endphp
@if ($trial?->onTrial)
    @if ($trial->expired())
        <div class="bg-danger px-6 py-2 text-center text-sm font-semibold text-white" role="alert">
            Tu prueba gratuita terminó y la captura de acarreos está detenida. Lo ya registrado sigue disponible. Para contratar un plan escríbenos; los celulares enviarán lo que tengan guardado al reactivarse.
        </div>
    @else
        <div class="bg-brand/20 px-6 py-2 text-center text-sm text-ink">
            @if ($trial->daysLeft !== null)
                Prueba gratuita: te quedan <strong>{{ $trial->daysLeft }} {{ $trial->daysLeft === 1 ? 'día' : 'días' }}</strong> o <strong>{{ number_format($trial->haulsLeft()) }} acarreos</strong>, lo que ocurra primero.
            @else
                Prueba gratuita: te quedan <strong>{{ number_format($trial->haulsLeft()) }} acarreos</strong>.
            @endif
        </div>
    @endif
@endif
