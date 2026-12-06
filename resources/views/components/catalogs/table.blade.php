{{-- Tabla de catálogo: encabezados en $head, filas en el slot. --}}
@props(['head' => [], 'empty' => false])
<div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-line">
    <table class="min-w-full text-sm">
        <thead class="border-b border-line text-left text-ink-soft">
            <tr>
                @foreach ($head as $column)
                    <th class="px-4 py-3 font-semibold">{{ $column }}</th>
                @endforeach
                <th class="px-4 py-3"><span class="sr-only">Acciones</span></th>
            </tr>
        </thead>
        <tbody>
            {{ $slot }}
            @if ($empty)
                <tr><td colspan="{{ count($head) + 1 }}" class="px-4 py-8 text-center text-ink-soft">Aún no hay registros.</td></tr>
            @endif
        </tbody>
    </table>
</div>
