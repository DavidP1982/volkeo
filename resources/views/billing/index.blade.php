{{-- Plan y créditos del cliente (COM-03). El pago se hace en la página de Stripe. --}}
@php
    $money = fn ($value, $currency = 'mxn') => '$'.number_format((float) $value, 2).' '.strtoupper($currency);
@endphp
<x-layouts.app title="Facturación">
    <h1 class="text-2xl font-extrabold">Plan y créditos</h1>
    <p class="mb-6 text-sm text-ink-soft">El plan incluye acarreos cada mes; los créditos cubren lo que exceda. Un crédito equivale a un acarreo y se devuelve si el acarreo se rechaza.</p>

    @if ($returned === 'plan')
        <p class="mb-6 rounded-lg bg-ok/10 p-3 text-sm text-ok" role="status">Recibimos tu pago. El plan se activa en cuanto Stripe lo confirme, normalmente en segundos; recarga la página.</p>
    @elseif ($returned === 'creditos')
        <p class="mb-6 rounded-lg bg-ok/10 p-3 text-sm text-ok" role="status">Recibimos tu compra. Los créditos se suman en cuanto Stripe confirme el pago; con OXXO puede tardar hasta un día.</p>
    @elseif ($returned === 'cancelado')
        <p class="mb-6 rounded-lg bg-surface p-3 text-sm text-ink-soft ring-1 ring-line" role="status">No se hizo ningún cargo.</p>
    @endif

    <x-flash />

    @error('billing')
        <p class="mb-6 rounded-lg bg-danger/10 p-3 text-sm text-danger" role="alert">{{ $message }}</p>
    @enderror

    @if ($canManage && $tenant->hasStripeId())
        <form method="POST" action="{{ route('billing.portal') }}" class="mb-6">
            @csrf
            <button type="submit" class="rounded-lg bg-white px-4 py-2.5 font-semibold text-ink ring-1 ring-line hover:ring-brand">Tarjeta, pagos y facturas</button>
            <span class="ml-2 text-sm text-ink-soft">
                Se abre el portal seguro de Stripe{{ $tenant->pm_last_four ? ' · tarjeta terminada en '.$tenant->pm_last_four : '' }}.
            </span>
        </form>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line">
            <p class="text-sm text-ink-soft">Plan</p>
            @if ($trial->onTrial)
                <p class="text-2xl font-extrabold">Prueba gratuita</p>
                <p class="text-sm text-ink-soft">{{ $trial->expired() ? 'Terminó' : 'Quedan '.number_format($trial->haulsLeft()).' acarreos'.($trial->daysLeft !== null ? ' o '.$trial->daysLeft.' días' : '') }}</p>
            @elseif ($billing->plan)
                <p class="text-2xl font-extrabold">{{ $billing->plan->name }}</p>
                <p class="text-sm text-ink-soft">
                    {{ $money($billing->plan->price, $billing->plan->currency) }} {{ $billing->plan->intervalLabel() }}
                    @if ($subscription?->pastDue())
                        · <span class="font-semibold text-danger">pago pendiente: Stripe lo reintentará</span>
                    @elseif ($subscription?->onGracePeriod())
                        · termina el {{ $subscription->ends_at?->timezone($tenant->timezone)->format('d/m/Y') }}
                    @endif
                </p>
            @else
                <p class="text-2xl font-extrabold">Sin plan</p>
                <p class="text-sm text-ink-soft">Cada acarreo usa un crédito.</p>
            @endif
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line">
            <p class="text-sm text-ink-soft">Acarreos este mes</p>
            <p class="text-3xl font-extrabold">{{ number_format($billing->haulsThisMonth) }}</p>
            @if ($billing->plan)
                <p class="text-sm text-ink-soft">{{ number_format($billing->haulsIncluded()) }} incluidos en el plan · quedan {{ number_format($billing->includedLeft()) }}</p>
            @endif
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line">
            <p class="text-sm text-ink-soft">Saldo de créditos</p>
            <p @class(['text-3xl font-extrabold', 'text-danger' => $billing->creditBalance < 0])>{{ number_format($billing->creditBalance) }}</p>
            @if ($billing->creditBalance < 0)
                <p class="text-sm text-danger">La captura se detiene al llegar a -{{ number_format($billing->overdraft) }}.</p>
            @endif
        </div>
    </div>

    @if ($plans->isNotEmpty() && ! $billing->subscribed)
        <h2 class="mt-8 mb-3 text-lg font-extrabold">Planes</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ($plans as $plan)
                <div class="flex flex-col rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line">
                    <p class="font-extrabold">{{ $plan->name }}</p>
                    <p class="text-2xl font-extrabold">{{ $money($plan->price, $plan->currency) }}</p>
                    <p class="mb-4 text-sm text-ink-soft">{{ $plan->intervalLabel() }} · {{ number_format($plan->hauls_included) }} acarreos al mes</p>
                    @if ($canManage)
                        <form method="POST" action="{{ route('billing.subscribe', $plan) }}" class="mt-auto">
                            @csrf
                            <button type="submit" class="w-full rounded-lg bg-brand px-4 py-2.5 font-semibold text-ink hover:bg-brand-hover">Contratar</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if ($packs->isNotEmpty())
        <h2 class="mt-8 mb-3 text-lg font-extrabold">Paquetes de créditos</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ($packs as $pack)
                <div class="flex flex-col rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line">
                    <p class="font-extrabold">{{ $pack->name }}</p>
                    <p class="text-2xl font-extrabold">{{ $money($pack->price, $pack->currency) }}</p>
                    <p class="mb-4 text-sm text-ink-soft">{{ number_format($pack->credits) }} créditos · pago único</p>
                    @if ($canManage)
                        <form method="POST" action="{{ route('billing.credits', $pack) }}" class="mt-auto">
                            @csrf
                            <button type="submit" class="w-full rounded-lg bg-ink px-4 py-2.5 font-semibold text-white">Comprar</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if ($plans->isEmpty() && $packs->isEmpty())
        <p class="mt-8 text-sm text-ink-soft">Aún no hay planes publicados. Escríbenos para contratar.</p>
    @elseif ($canManage)
        <p class="mt-3 text-xs text-ink-soft">Pagas en la página segura de Stripe con tarjeta, Google Pay o Apple Pay. Volkeo nunca ve los datos de tu tarjeta.</p>
    @endif

    <h2 class="mt-8 mb-3 text-lg font-extrabold">Facturas (CFDI)</h2>
    @if (! $tenant->hasFiscalData())
        <p class="mb-3 rounded-lg bg-brand/20 p-3 text-sm text-ink" role="status">Captura tus datos fiscales para recibir factura de cada pago. Los pagos hechos antes se facturan al guardarlos.</p>
    @endif
    <x-catalogs.table :head="['Pago', 'Concepto', 'Total', 'Folio fiscal', 'Estatus', '']" :empty="$cfdis->isEmpty()">
        @foreach ($cfdis as $cfdi)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 whitespace-nowrap">{{ $cfdi->paid_at->timezone($tenant->timezone)->format('d/m/Y') }}</td>
                <td class="px-4 py-3">{{ $cfdi->concept }}</td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $money($cfdi->total, $cfdi->currency) }}</td>
                <td class="px-4 py-3 font-mono text-xs">{{ $cfdi->uuid ?? '—' }}</td>
                <td class="px-4 py-3">
                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $cfdi->status->badgeClasses() }}">{{ $cfdi->status->label() }}</span>
                    @if ($cfdi->error && $cfdi->status !== App\Domain\Billing\Enums\CfdiStatus::Issued)
                        <p class="mt-1 text-xs text-ink-soft">{{ $cfdi->error }}</p>
                    @endif
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                    @if ($cfdi->status === App\Domain\Billing\Enums\CfdiStatus::Issued)
                        <a href="{{ route('billing.cfdi.download', [$cfdi, 'pdf']) }}" class="font-semibold text-brand-ink hover:underline">PDF</a>
                        <a href="{{ route('billing.cfdi.download', [$cfdi, 'xml']) }}" class="ml-2 font-semibold text-brand-ink hover:underline">XML</a>
                    @elseif ($canManage)
                        <form method="POST" action="{{ route('billing.cfdi.retry', $cfdi) }}">
                            @csrf
                            <button type="submit" class="font-semibold text-brand-ink hover:underline">Reintentar</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-catalogs.table>

    @if ($canManage)
        <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line">
            <h3 class="font-extrabold">Datos fiscales</h3>
            <p class="mb-4 text-sm text-ink-soft">Tal como aparecen en tu constancia de situación fiscal. La razón social va sin el régimen societario (sin "S.A. de C.V.").</p>
            <form method="POST" action="{{ route('billing.fiscal') }}" class="grid gap-x-4 sm:grid-cols-2">
                @csrf
                @method('PUT')
                <x-field name="legal_name" label="Razón social" :value="old('legal_name', $tenant->legal_name)" />
                <x-field name="rfc" label="RFC" :value="old('rfc', $tenant->rfc)" maxlength="13" />
                <x-select name="fiscal_regime" label="Régimen fiscal" :options="$regimes" :value="old('fiscal_regime', $tenant->fiscal_regime)" placeholder="Elige uno" />
                <x-field name="tax_zip_code" label="Código postal fiscal" :value="old('tax_zip_code', $tenant->tax_zip_code)" inputmode="numeric" maxlength="5" />
                <x-select name="cfdi_use" label="Uso del CFDI" :options="$cfdiUses" :value="old('cfdi_use', $tenant->cfdi_use ?? 'G03')" />
                <x-field name="billing_email" label="Correo para recibir facturas (opcional)" type="email" :value="old('billing_email', $tenant->billing_email)" />
                <div class="sm:col-span-2"><button type="submit" class="rounded-lg bg-ink px-4 py-2.5 font-semibold text-white">Guardar datos fiscales</button></div>
            </form>
        </section>
    @endif

    <h2 class="mt-8 mb-3 text-lg font-extrabold">Movimientos de créditos</h2>
    <x-catalogs.table :head="['Fecha', 'Movimiento', 'Detalle', 'Créditos', 'Saldo']" :empty="$entries->isEmpty()">
        @foreach ($entries as $entry)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 whitespace-nowrap">{{ $entry->created_at->timezone($tenant->timezone)->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3">{{ $entry->type->label() }}</td>
                <td class="px-4 py-3">
                    @if ($entry->haul_id)
                        <a href="{{ route('hauls.show', $entry->haul_id) }}" class="text-brand-ink hover:underline">Acarreo #{{ $entry->haul_id }}</a>
                    @endif
                    {{ $entry->note }}
                </td>
                <td @class(['px-4 py-3 font-semibold', 'text-ok' => $entry->quantity > 0, 'text-danger' => $entry->quantity < 0])>{{ $entry->quantity > 0 ? '+' : '' }}{{ number_format($entry->quantity) }}</td>
                <td class="px-4 py-3">{{ number_format($entry->balance) }}</td>
            </tr>
        @endforeach
    </x-catalogs.table>
</x-layouts.app>
