{{-- Usuarios del cliente e invitaciones pendientes (ACC-05, ROL-03). --}}
<x-layouts.app title="Usuarios">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-extrabold">Usuarios</h1>
        <a href="{{ route('users.create') }}" class="rounded-lg bg-brand px-4 py-2.5 font-semibold text-ink hover:bg-brand-hover">Invitar usuario</a>
    </div>

    <x-flash />
    @error('email')
        <p class="mb-6 rounded-lg bg-danger/10 p-3 text-sm text-danger" role="alert">{{ $message }}</p>
    @enderror

    @php $siteScoped = array_map(fn ($role) => $role->value, \App\Domain\Hauls\Support\HaulVisibility::SITE_SCOPED); @endphp

    <x-catalogs.table :head="['Nombre', 'Correo', 'Roles', 'Sitios']" :empty="$users->isEmpty()">
        @foreach ($users as $user)
            @php
                $roleNames = $user->roles->pluck('name')->all();
                $limited = array_intersect($roleNames, $siteScoped) !== [] && ! \App\Domain\Hauls\Support\HaulVisibility::seesAll($user);
            @endphp
            <tr class="border-b border-line last:border-0">
                <td class="px-4 py-3 font-semibold">{{ $user->name }}</td>
                <td class="px-4 py-3">{{ $user->email }}</td>
                <td class="px-4 py-3">
                    {{ collect($roleNames)->map(fn ($name) => \App\Domain\Identity\Authorization\DefaultRole::tryFrom($name)?->label() ?? $name)->join(', ') }}
                </td>
                <td class="px-4 py-3">
                    @if (! $limited)
                        <span class="text-ink-soft">Todos</span>
                    @elseif ($user->sites->isEmpty())
                        <span class="font-semibold text-warn">Ninguno: no ve acarreos</span>
                    @else
                        {{ $user->sites->pluck('name')->sort()->join(', ') }}
                    @endif
                </td>
                <td class="px-4 py-3 text-right"><a href="{{ route('users.edit', $user->id) }}" class="font-semibold text-brand-ink hover:underline">Editar</a></td>
            </tr>
        @endforeach
    </x-catalogs.table>

    @if ($invitations->isNotEmpty())
        <h2 class="mb-3 mt-10 text-lg font-extrabold">Invitaciones pendientes</h2>
        <x-catalogs.table :head="['Nombre', 'Correo', 'Rol', 'Vence']">
            @foreach ($invitations as $invitation)
                <tr class="border-b border-line last:border-0">
                    <td class="px-4 py-3 font-semibold">{{ $invitation->name }}</td>
                    <td class="px-4 py-3">{{ $invitation->email }}</td>
                    <td class="px-4 py-3">{{ $invitation->role->label() }}</td>
                    <td class="px-4 py-3">
                        @if ($invitation->isUsable())
                            {{ $invitation->expires_at->timezone(auth()->user()->tenant?->timezone ?? 'UTC')->format('d/m/Y H:i') }}
                        @else
                            <span class="font-semibold text-warn">Venció</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex justify-end gap-4">
                            <form method="POST" action="{{ route('users.invitations.resend', $invitation->id) }}">
                                @csrf
                                <button type="submit" class="font-semibold text-brand-ink hover:underline">Reenviar</button>
                            </form>
                            <form method="POST" action="{{ route('users.invitations.cancel', $invitation->id) }}" data-confirm="¿Cancelar la invitación de {{ $invitation->email }}?">
                                @csrf
                                <button type="submit" class="font-semibold text-danger hover:underline">Cancelar</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-catalogs.table>
    @endif
</x-layouts.app>
