{{-- Importación de catálogos desde Excel (CAT-08). $types: catálogos que el usuario puede importar. --}}
<x-catalogs.layout title="Importar desde Excel">
    @php $importErrors = session('import_errors', []); @endphp

    @if ($importErrors !== [])
        <div class="mb-6 rounded-2xl bg-danger/10 p-5 ring-1 ring-danger/30" role="alert">
            <p class="font-semibold text-danger">No se importó nada. Corrige el archivo y vuelve a subirlo.</p>
            <ul class="mt-3 space-y-1 text-sm">
                @foreach ($importErrors as $error)
                    <li>
                        @if ($error['row'] !== null)
                            <span class="font-semibold">Fila {{ $error['row'] }}:</span>
                        @endif
                        {{ $error['message'] }}
                    </li>
                @endforeach
            </ul>
            @if (count($importErrors) >= \App\Domain\Catalogs\Actions\ImportCatalog::MAX_ERRORS)
                <p class="mt-3 text-sm text-ink-soft">Se muestran los primeros {{ \App\Domain\Catalogs\Actions\ImportCatalog::MAX_ERRORS }} errores.</p>
            @endif
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('catalogs.import.store') }}" enctype="multipart/form-data" class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-line sm:p-8">
            @csrf
            <x-select name="type" label="Catálogo" :value="old('type')" placeholder="Elige un catálogo"
                :options="collect($types)->mapWithKeys(fn ($type) => [$type->value => $type->label()])->all()" required />

            <div class="mb-5">
                <label for="file" class="mb-1 block text-sm font-semibold">Archivo de Excel (.xlsx, máximo 2 MB y {{ number_format(\App\Domain\Catalogs\Actions\ImportCatalog::MAX_ROWS) }} renglones)</label>
                <input id="file" name="file" type="file" required accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                    class="block w-full rounded-lg border border-line bg-white px-3 py-2 text-sm file:mr-4 file:rounded-md file:border-0 file:bg-surface file:px-3 file:py-1.5 file:font-semibold">
                @error('file')
                    <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            <x-button>Importar</x-button>

            <p class="mt-4 text-sm text-ink-soft">
                Si una fila tiene errores no se guarda ninguna. Los registros que ya existen se actualizan y las celdas vacías conservan lo guardado.
                Importa primero transportistas y materiales, y después choferes y camiones, que los mencionan por nombre.
            </p>
        </form>

        <div class="space-y-3">
            @foreach ($types as $type)
                <details class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-line" @if (old('type') === $type->value) open @endif>
                    <summary class="cursor-pointer font-semibold">{{ $type->label() }}</summary>
                    <a href="{{ route('catalogs.import.template', $type->value) }}" class="mt-3 inline-block font-semibold text-brand-ink hover:underline">Descargar plantilla</a>
                    <table class="mt-3 w-full text-left text-sm">
                        <tbody>
                            @foreach ($type->columns() as $label => [$field, $required, $help])
                                <tr class="border-b border-line last:border-0">
                                    <td class="py-2 pr-4 align-top font-semibold whitespace-nowrap">{{ $label }}@if ($required)<span class="text-danger" title="Obligatoria"> *</span>@endif</td>
                                    <td class="py-2 text-ink-soft">{{ $help }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </details>
            @endforeach
        </div>
    </div>
</x-catalogs.layout>
