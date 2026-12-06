<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Catalogs;

use App\Domain\Catalogs\Actions\ImportCatalog;
use App\Domain\Catalogs\Enums\CatalogImportType;
use App\Domain\Catalogs\Imports\CatalogImportFailed;
use App\Domain\Catalogs\Imports\CatalogTemplate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogs\CatalogImportRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Importación de catálogos desde Excel (CAT-08): pantalla, plantillas y subida.
 */
final class CatalogImportController extends Controller
{
    /**
     * Pantalla con los catálogos que el usuario puede importar y la ayuda de cada columna.
     */
    public function create(Request $request): View
    {
        $types = $this->allowedTypes($request);
        abort_if($types === [], 403);

        return view('catalogs.import', ['types' => $types]);
    }

    /**
     * Descarga la plantilla vacía de un catálogo.
     */
    public function template(Request $request, string $type): BinaryFileResponse
    {
        $catalog = CatalogImportType::tryFrom($type);
        abort_if($catalog === null, 404);
        abort_unless($this->actor($request)->can('create', $catalog->modelClass()), 403);

        return Excel::download(new CatalogTemplate($catalog), 'plantilla-'.$catalog->value.'.xlsx');
    }

    /**
     * Importa el archivo. Si tiene errores no se guarda nada y se muestran por fila.
     */
    public function store(CatalogImportRequest $request, ImportCatalog $import): RedirectResponse
    {
        $type = $request->catalogType();

        try {
            $result = $import->handle($this->actor($request), $type, $request->spreadsheet());
        } catch (CatalogImportFailed $failed) {
            return redirect()->route('catalogs.import.create')
                ->withInput(['type' => $type->value])
                ->with('import_errors', $failed->errors);
        }

        return redirect()->route('catalogs.import.create')
            ->withInput(['type' => $type->value])
            ->with('status', $type->label().' importados: '.$result->summary());
    }

    /**
     * Catálogos en los que el usuario puede dar de alta.
     *
     * @return list<CatalogImportType>
     */
    private function allowedTypes(Request $request): array
    {
        $user = $this->actor($request);

        return array_values(array_filter(
            CatalogImportType::cases(),
            fn (CatalogImportType $type): bool => $user->can('create', $type->modelClass()),
        ));
    }
}
