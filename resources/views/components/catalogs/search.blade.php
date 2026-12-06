{{-- Buscador de las listas de catálogos. --}}
@props(['value' => '', 'placeholder' => 'Buscar'])
<form method="GET" class="mb-4 flex gap-2" role="search">
    <input type="search" name="q" value="{{ $value }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}"
        class="w-full max-w-sm rounded-lg border border-line bg-white px-3 py-2 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">
    <button type="submit" class="rounded-lg border border-line bg-white px-4 py-2 font-semibold hover:border-ink">Buscar</button>
</form>
