{{-- Casillas de sitios asignados (ROL-03). $sites: [id => nombre]; $selected: ids marcados. --}}
<fieldset class="mb-5">
    <legend class="mb-1 text-sm font-semibold">Sitios asignados</legend>
    <p class="mb-3 text-sm text-ink-soft">Residente y consulta solo ven los acarreos de estos sitios. Si no tiene ninguno, no verá acarreos. Los demás roles no se limitan por sitio.</p>
    @if ($sites === [])
        <p class="text-sm text-ink-soft">Aún no hay sitios dados de alta.</p>
    @else
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach ($sites as $siteId => $siteName)
                <label class="flex items-center gap-3 rounded-lg border border-line px-3 py-2 text-sm">
                    <input type="checkbox" name="site_ids[]" value="{{ $siteId }}" @checked(in_array((int) $siteId, $selected, true))
                        class="size-5 rounded border-line text-brand focus:ring-brand/40">
                    {{ $siteName }}
                </label>
            @endforeach
        </div>
    @endif
    @error('site_ids')
        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
    @error('site_ids.*')
        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
</fieldset>
