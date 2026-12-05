{{-- Cubo de Volkeo (isotipo). Cara superior amarilla, izquierda en currentColor, derecha en acero. --}}
@props(['dark' => false])
<svg viewBox="0 0 100 112" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" {{ $attributes }}>
    <polygon points="50,0 100,28 50,56 0,28" class="fill-brand" />
    <polygon points="0,28 50,56 50,112 0,84" fill="currentColor" />
    <polygon points="50,56 100,28 100,84 50,112" class="{{ $dark ? 'fill-steel-light' : 'fill-steel' }}" />
</svg>
