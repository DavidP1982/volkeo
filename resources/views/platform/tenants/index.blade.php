{{-- Clientes de Volkeo para MASTER y soporte (MAS-01). --}}
<x-layouts.app title="Clientes">
    <h1 class="text-2xl font-extrabold">Clientes</h1>
    <p class="mb-6 text-sm text-ink-soft">Plan, acarreos del mes en curso (UTC), saldo de créditos y estatus. Solo datos comerciales: la operación de cada cliente no se ve aquí.</p>

    <form method="GET" action="{{ route('platform.tenants.index') }}" class="mb-4 flex flex-wrap items-end gap-x-4">
        <x-field name="q" label="Buscar por nombre, razón social o RFC" :value="$search" />
        <x-select name="estatus" label="Estatus" :value="$status?->value" :options="collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()" placeholder="Todos" />
        <div class="mb-5"><button type="submit" class="rounded-lg bg-ink px-4 py-2.5 font-semibold text-white">Ver</button></div>
    </form>

    <x-catalogs.table :head="['Cliente', 'Plan', 'Acarreos del mes', 'Saldo', 'Usuarios', 'Alta', 'Estatus']" :empty="$tenants->isEmpty()">
        @foreach ($tenants as $tenant)
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3">
                    <p class="font-semibold">{{ $tenant->name }}</p>
                    <p class="text-xs text-ink-soft">{{ $tenant->rfc ?? 'Sin RFC' }}</p>
                </td>
                <td class="px-4 py-3">{{ $tenant->plan_name ?? ($tenant->status === App\Domain\Tenants\Enums\TenantStatus::Trial ? 'Prueba gratuita' : 'Sin plan') }}</td>
                <td class="px-4 py-3">{{ number_format($tenant->hauls_this_month) }}</td>
                <td @class(['px-4 py-3 font-semibold', 'text-danger' => $tenant->credit_balance < 0])>{{ number_format($tenant->credit_balance) }}</td>
                <td class="px-4 py-3">{{ number_format($tenant->users_count) }}</td>
                <td class="px-4 py-3 whitespace-nowrap">{{ $tenant->created_at->format('d/m/Y') }}</td>
                <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $tenant->status->badgeClasses() }}">{{ $tenant->status->label() }}</span></td>
                <td class="px-4 py-3 text-right"><a href="{{ route('platform.tenants.show', $tenant) }}" class="font-semibold text-brand-ink hover:underline">Ver</a></td>
            </tr>
        @endforeach
    </x-catalogs.table>

    <div class="mt-4">{{ $tenants->links() }}</div>
</x-layouts.app>
