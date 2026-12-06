{{-- Casilla con etiqueta. --}}
@props(['name', 'label', 'checked' => false])
<label class="mb-5 flex items-center gap-3 text-sm font-semibold">
    <input type="checkbox" name="{{ $name }}" value="1" @checked($checked)
        class="size-5 rounded border-line text-brand focus:ring-brand/40">
    {{ $label }}
</label>
