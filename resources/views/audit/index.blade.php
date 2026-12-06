<x-layouts.app title="Bitácora">
    <h1 class="mb-6 text-2xl font-extrabold">Bitácora de auditoría</h1>

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-line">
        <table class="min-w-full text-sm">
            <thead class="border-b border-line text-left text-ink-soft">
                <tr>
                    <th class="px-4 py-3 font-medium">Fecha y hora</th>
                    <th class="px-4 py-3 font-medium">Usuario</th>
                    <th class="px-4 py-3 font-medium">Evento</th>
                    <th class="px-4 py-3 font-medium">IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($entries as $entry)
                    <tr class="border-b border-line last:border-0">
                        <td class="whitespace-nowrap px-4 py-3">{{ $entry->created_at?->timezone($timezone)->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $entry->causer?->name ?? 'Anónimo' }}</td>
                        <td class="px-4 py-3">{{ $entry->description }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $entry->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-ink-soft">Aún no hay eventos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $entries->links() }}</div>
</x-layouts.app>
