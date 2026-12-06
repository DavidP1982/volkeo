<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Imports;

use App\Domain\Catalogs\Enums\CatalogImportType;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Plantilla vacía de Excel para importar un catálogo (CAT-08).
 *
 * Solo lleva los encabezados: un renglón de ejemplo se importaría si el
 * usuario olvida borrarlo. La ayuda de cada columna está en la pantalla.
 */
final readonly class CatalogTemplate implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * @param  list<list<mixed>>  $rows  Renglones de datos; vacío para la plantilla.
     */
    public function __construct(
        private CatalogImportType $type,
        private array $rows = [],
    ) {}

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        return $this->rows;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_keys($this->type->columns());
    }

    public function title(): string
    {
        return $this->type->label();
    }
}
