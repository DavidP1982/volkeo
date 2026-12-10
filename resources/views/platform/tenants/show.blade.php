{{-- Ficha comercial de un cliente para MASTER y soporte (MAS-01, MAS-02). --}}
@php
    $suspended = $tenant->status === App\Domain\Tenants\Enums\TenantStatus::Suspended;
@endphp
<x-layouts.app :title="$tenant->name">
    <a href="{{ route('platform.tenants.index') }}" class="text-sm font-semibold text-ink-soft hover:text-ink">← Clientes</a>
    <div class="mt-2 mb-6 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-extrabold">{{ $tenant->name }}</h1>
        <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $tenant->status->badgeClasses() }}">{{ $tenant->status->label() }}</span>
    </div>

    <x-flash />
    @if ($errors->any())
        <p class="mb-6 rounded-lg bg-danger/10 p-3 text-sm text-danger" role="alert">{{ $errors->first() }}</p>
    @endif

    @if ($suspended)
        <p class="mb-6 rounded-lg bg-danger/10 p-3 text-sm text-danger">Suspendido el {{ $tenant->suspended_at?->format('d/m/Y H:i') }} UTC: {{ $tenant->suspension_reason }}</p>
    @endif

    <div class="grid gap-4 sm:grid-cols-4">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line">
            <p class="text-sm text-ink-soft">Plan</p>
            <p class="text-xl font-extrabold">{{ $trial->onTrial ? 'Prueba gratuita' : ($billing->plan?->name ?? 'Sin plan') }}</p>
            @if ($trial->onTrial)
                <p class="text-sm text-ink-soft">{{ $trial->expired() ? 'Terminó' : 'Quedan '.number_format($trial->haulsLeft()).' acarreos' }}</p>
            @endif
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line">
            <p class="text-sm text-ink-soft">Acarreos este mes</p>
            <p class="text-xl font-extrabold">{{ number_format($trial->onTrial ? $trial->haulsUsed : $billing->haulsThisMonth) }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line">
            <p class="text-sm text-ink-soft">Saldo de créditos</p>
            <p @class(['text-xl font-extrabold', 'text-danger' => $tenant->credit_balance < 0])>{{ number_format($tenant->credit_balance) }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line">
            <p class="text-sm text-ink-soft">Datos fiscales</p>
            <p class="font-semibold">{{ $tenant->legal_name ?? '—' }}</p>
            <p class="text-sm text-ink-soft">{{ $tenant->rfc ?? 'Sin RFC' }} · alta {{ $tenant->created_at->format('d/m/Y') }}</p>
        </div>
    </div>

    @can('platform.manage')
        <div class="mt-6 grid gap-4 lg:grid-cols-2">
            <form method="POST" action="{{ $suspended ? route('platform.tenants.reactivate', $tenant) : route('platform.tenants.suspend', $tenant) }}" class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line">
                @csrf
                <h2 class="mb-1 font-extrabold">{{ $suspended ? 'Reactivar' : 'Suspender' }}</h2>
                <p class="mb-4 text-sm text-ink-soft">{{ $suspended ? 'Regresa a su estatus anterior y sus dispositivos vuelven a registrar.' : 'Conserva todos sus datos; sus dispositivos dejan de registrar acarreos.' }}</p>
                <x-field name="reason" label="Motivo (queda en la bitácora)" maxlength="255" required />
                <button type="submit" @class(['rounded-lg px-4 py-2.5 font-semibold text-white', 'bg-danger' => ! $suspended, 'bg-ok' => $suspended])>{{ $suspended ? 'Reactivar cliente' : 'Suspender cliente' }}</button>
            </form>

            <form method="POST" action="{{ route('platform.tenants.credits', $tenant) }}" class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line">
                @csrf
                <h2 class="mb-1 font-extrabold">Ajustar créditos</h2>
                <p class="mb-4 text-sm text-ink-soft">Tarifa especial pagada por transferencia, cortesía o corrección. Usa signo menos para restar.</p>
                <div class="grid gap-x-4 sm:grid-cols-3">
                    <x-field name="quantity" label="Créditos" type="number" inputmode="numeric" required />
                    <div class="sm:col-span-2"><x-field name="reason" label="Motivo" maxlength="255" required /></div>
                </div>
                <button type="submit" class="rounded-lg bg-ink px-4 py-2.5 font-semibold text-white">Registrar ajuste</button>
            </form>
        </div>
    @endcan

    <h2 class="mt-8 mb-3 text-lg font-extrabold">Usuarios</h2>
    <x-catalogs.table :head="['Nombre', 'Correo', 'Alta']" :empty="$users->isEmpty()">
        @foreach ($users as $member)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3">{{ $member->name }}</td>
                <td class="px-4 py-3">{{ $member->email }}</td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $member->created_at?->format('d/m/Y') }}</td>
                <td></td>
            </tr>
        @endforeach
    </x-catalogs.table>

    <h2 class="mt-8 mb-3 text-lg font-extrabold">Últimos movimientos de créditos</h2>
    <x-catalogs.table :head="['Fecha (UTC)', 'Movimiento', 'Detalle', 'Créditos', 'Saldo']" :empty="$entries->isEmpty()">
        @foreach ($entries as $entry)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 whitespace-nowrap">{{ $entry->created_at->format('d/m/Y H:i') }}</td>
                <td class="px-4 py-3">{{ $entry->type->label() }}</td>
                <td class="px-4 py-3">{{ $entry->haul_id ? 'Acarreo #'.$entry->haul_id : '' }} {{ $entry->note }}</td>
                <td @class(['px-4 py-3 font-semibold', 'text-ok' => $entry->quantity > 0, 'text-danger' => $entry->quantity < 0])>{{ $entry->quantity > 0 ? '+' : '' }}{{ number_format($entry->quantity) }}</td>
                <td class="px-4 py-3">{{ number_format($entry->balance) }}</td>
            </tr>
        @endforeach
    </x-catalogs.table>
</x-layouts.app>
