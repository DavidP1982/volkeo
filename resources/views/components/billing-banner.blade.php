{{-- Aviso de cuenta suspendida (MAS-01), prueba gratuita (COM-02) y saldo de créditos (COM-03). --}}
@php
    $tenant = app(App\Support\Tenancy\TenantContext::class)->get();
    $trial = $tenant ? App\Domain\Tenants\Support\TrialStatus::for($tenant) : null;
    $billing = $tenant && ! $trial?->onTrial ? App\Domain\Billing\Support\BillingStatus::for($tenant) : null;
    $billingLink = $tenant && auth()->user()?->can('viewBilling', $tenant) ? route('billing.index') : null;
@endphp
@if ($tenant?->status === App\Domain\Tenants\Enums\TenantStatus::Suspended)
    <div class="bg-danger px-6 py-2 text-center text-sm font-semibold text-white" role="alert">
        Tu cuenta está suspendida y la captura de acarreos está detenida. Lo ya registrado sigue disponible. Escríbenos para reactivarla.
    </div>
@elseif ($trial?->onTrial)
    @if ($trial->expired())
        <div class="bg-danger px-6 py-2 text-center text-sm font-semibold text-white" role="alert">
            Tu prueba gratuita terminó y la captura de acarreos está detenida. Lo ya registrado sigue disponible; los celulares enviarán lo que tengan guardado al contratar.
            @if ($billingLink)
                <a href="{{ $billingLink }}" class="underline">Contratar un plan</a>
            @endif
        </div>
    @else
        <div class="bg-brand/20 px-6 py-2 text-center text-sm text-ink">
            @if ($trial->daysLeft !== null)
                Prueba gratuita: te quedan <strong>{{ $trial->daysLeft }} {{ $trial->daysLeft === 1 ? 'día' : 'días' }}</strong> o <strong>{{ number_format($trial->haulsLeft()) }} acarreos</strong>, lo que ocurra primero.
            @else
                Prueba gratuita: te quedan <strong>{{ number_format($trial->haulsLeft()) }} acarreos</strong>.
            @endif
            @if ($billingLink)
                <a href="{{ $billingLink }}" class="font-semibold underline">Ver planes</a>
            @endif
        </div>
    @endif
@elseif ($billing?->captureBlocked())
    <div class="bg-danger px-6 py-2 text-center text-sm font-semibold text-white" role="alert">
        Se acabaron los créditos y la captura de acarreos está detenida. Los celulares enviarán lo que tengan guardado al comprar créditos.
        @if ($billingLink)
            <a href="{{ $billingLink }}" class="underline">Comprar créditos</a>
        @endif
    </div>
@elseif ($billing?->lowCredit())
    <div class="bg-brand/20 px-6 py-2 text-center text-sm text-ink" role="status">
        Saldo de créditos: <strong>{{ number_format($billing->creditBalance) }}</strong>. La captura sigue hasta -{{ number_format($billing->overdraft) }}; después se detiene.
        @if ($billingLink)
            <a href="{{ $billingLink }}" class="font-semibold underline">Comprar créditos</a>
        @endif
    </div>
@endif
