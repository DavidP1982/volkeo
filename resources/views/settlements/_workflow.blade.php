{{-- Flujo del corte (COR-03): quién hizo cada paso y las acciones que le tocan al usuario. --}}
@php
    $when = fn ($date) => $date?->timezone($timezone)->format('d/m/Y H:i');
    $steps = [
        ['Generado', $settlement->generator, $settlement->created_at],
        ['Revisado', $settlement->reviewer, $settlement->reviewed_at],
        ['Autorizado', $settlement->authorizer, $settlement->authorized_at],
        ['Pagado', $settlement->payer, $settlement->paid_at],
    ];
    $isAuthorized = $settlement->status === App\Domain\Settlements\Enums\SettlementStatus::Authorized;
@endphp
<section class="mb-6 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line">
    <ol class="grid gap-3 text-sm sm:grid-cols-4">
        @foreach ($steps as [$label, $who, $at])
            <li @class(['rounded-lg px-3 py-2 ring-1', 'bg-ok/10 ring-ok/30' => $at, 'ring-line text-ink-soft' => ! $at])>
                <p class="font-semibold">{{ $label }}</p>
                <p>{{ $at ? $who?->name.' · '.$when($at) : 'Pendiente' }}</p>
            </li>
        @endforeach
    </ol>
    @if ($settlement->payment_reference)
        <p class="mt-3 text-sm"><span class="text-ink-soft">Referencia del pago:</span> <span class="font-semibold">{{ $settlement->payment_reference }}</span></p>
    @endif

    @error('code')
        <p class="mt-4 rounded-lg bg-danger/10 px-4 py-3 text-sm font-semibold text-danger">{{ $message }}</p>
    @enderror

    <div class="mt-4 flex flex-wrap items-start gap-4">
        @can('review', $settlement)
            <form method="POST" action="{{ route('settlements.review', $settlement) }}">
                @csrf
                <button type="submit" class="rounded-lg bg-brand px-4 py-2.5 font-semibold text-ink hover:bg-brand-hover">Marcar como revisado</button>
            </form>
        @endcan

        @can('approve', $settlement)
            <form method="POST" action="{{ route('settlements.approve', $settlement) }}" class="flex flex-wrap items-end gap-3">
                @csrf
                @if ($needsTwoFactor)
                    <div>
                        <label for="code" class="mb-1 block text-sm font-semibold">Código de tu app de autenticación</label>
                        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required class="w-40 rounded-lg border-line">
                        <p class="mt-1 max-w-xs text-xs text-ink-soft">Generaste este corte y eres el único administrador; confirma con tu código.</p>
                    </div>
                @endif
                <button type="submit" class="rounded-lg bg-brand px-4 py-2.5 font-semibold text-ink hover:bg-brand-hover">Autorizar corte</button>
            </form>
        @endcan

        @can('markPaid', $settlement)
            <form method="POST" action="{{ route('settlements.pay', $settlement) }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label for="payment_reference" class="mb-1 block text-sm font-semibold">Referencia (opcional)</label>
                    <input id="payment_reference" name="payment_reference" value="{{ old('payment_reference') }}" maxlength="100" placeholder="Transferencia, cheque…" class="w-56 rounded-lg border-line">
                </div>
                <button type="submit" class="rounded-lg bg-brand px-4 py-2.5 font-semibold text-ink hover:bg-brand-hover">Marcar como pagado</button>
            </form>
        @endcan
    </div>

    @can('reopen', $settlement)
        <details class="mt-4" @if ($errors->has('reason')) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-ink-soft">Regresar a borrador</summary>
            <form method="POST" action="{{ route('settlements.reopen', $settlement) }}" class="mt-3 max-w-xl">
                @csrf
                <x-field name="reason" label="Motivo" :value="old('reason')" maxlength="255" required />
                <button type="submit" class="rounded-lg bg-ink px-4 py-2.5 font-semibold text-white">Regresar a borrador</button>
            </form>
        </details>
    @endcan

    @can('cancel', $settlement)
        <details class="mt-4" @if ($errors->has('reason')) open @endif>
            <summary class="cursor-pointer text-sm font-semibold text-danger">{{ $isAuthorized ? 'Cancelar corte autorizado' : 'Descartar corte' }}</summary>
            <p class="mt-2 text-sm text-ink-soft">El corte queda cancelado en la bitácora y sus acarreos quedan libres para generar otro.</p>
            <form method="POST" action="{{ route('settlements.cancel', $settlement) }}" class="mt-3 max-w-xl">
                @csrf
                <x-field name="reason" label="Motivo" :value="old('reason')" maxlength="255" required />
                <button type="submit" class="rounded-lg bg-danger px-4 py-2.5 font-semibold text-white">{{ $isAuthorized ? 'Cancelar corte' : 'Descartar corte' }}</button>
            </form>
        </details>
    @endcan
</section>
