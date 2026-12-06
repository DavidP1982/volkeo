{{-- Botón principal: amarillo Volkeo con texto carbón (el blanco no cumple contraste). --}}
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'w-full rounded-lg bg-brand px-4 py-3 font-semibold text-ink hover:bg-brand-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2']) }}>
    {{ $slot }}
</button>
