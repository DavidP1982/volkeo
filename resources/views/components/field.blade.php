{{-- Campo de formulario con etiqueta y mensaje de error. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null])
<div class="mb-5">
    <label for="{{ $name }}" class="mb-1 block text-sm font-semibold">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
        {{ $attributes->merge(['class' => 'block w-full rounded-lg border border-line px-3 py-2 bg-white focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40']) }}>
    @error($name)
        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
</div>
