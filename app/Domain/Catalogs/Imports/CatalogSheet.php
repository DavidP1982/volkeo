<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithLimit;

/**
 * Lectura en bruto de la hoja de un catálogo (CAT-08).
 *
 * No usa WithHeadingRow: los encabezados se revisan en ImportCatalog para
 * poder avisar qué columna falta. Las fórmulas se leen ya calculadas y se
 * corta en el límite de renglones para no cargar archivos enormes.
 */
final readonly class CatalogSheet implements Import, WithCalculatedFormulas, WithLimit
{
    /**
     * @param  int  $maxRows  Renglones de datos permitidos (sin contar el encabezado).
     */
    public function __construct(private int $maxRows) {}

    /**
     * Lee un renglón de más para saber si el archivo se pasa del límite.
     */
    public function limit(): int
    {
        return $this->maxRows + 2;
    }
}
