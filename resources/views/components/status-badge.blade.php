{{-- Estado activo / inactivo de un registro de catálogo. --}}
@props(['active'])
@if ($active)
    <span class="rounded-full bg-ok/10 px-2 py-0.5 text-xs font-semibold text-ok">Activo</span>
@else
    <span class="rounded-full bg-line px-2 py-0.5 text-xs font-semibold text-ink-soft">Inactivo</span>
@endif
