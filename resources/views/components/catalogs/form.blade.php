{{-- Tarjeta de formulario de catálogo con botones Guardar / Cancelar. --}}
@props(['action', 'method' => 'POST', 'cancel', 'readonly' => false, 'files' => false])
<form method="POST" action="{{ $action }}" @if ($files) enctype="multipart/form-data" @endif class="max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line sm:p-8">
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif
    <fieldset @disabled($readonly)>
        {{ $slot }}
    </fieldset>
    <div class="mt-2 flex items-center gap-4">
        @unless ($readonly)
            <button type="submit" class="rounded-lg bg-brand px-6 py-3 font-semibold text-ink hover:bg-brand-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2">Guardar</button>
        @endunless
        <a href="{{ $cancel }}" class="font-semibold text-ink-soft hover:text-ink">{{ $readonly ? 'Volver' : 'Cancelar' }}</a>
    </div>
</form>
