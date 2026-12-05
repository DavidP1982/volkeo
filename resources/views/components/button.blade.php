{{-- Botón principal. --}}
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'w-full rounded-lg bg-brand px-4 py-2.5 font-semibold text-white hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand/40']) }}>
    {{ $slot }}
</button>
