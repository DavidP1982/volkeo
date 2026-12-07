<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Imports;

/**
 * Resultado de una importación exitosa (CAT-08).
 */
final readonly class CatalogImportResult
{
    /**
     * @param  int  $created  Registros nuevos.
     * @param  int  $updated  Registros existentes que cambiaron.
     * @param  int  $unchanged  Registros existentes que ya tenían esos datos.
     */
    public function __construct(
        public int $created,
        public int $updated,
        public int $unchanged = 0,
    ) {}

    /**
     * Mensaje para el usuario, por ejemplo "3 nuevos, 2 actualizados y 1 sin cambios.".
     */
    public function summary(): string
    {
        return $this->created.' nuevos, '.$this->updated.' actualizados y '.$this->unchanged.' sin cambios.';
    }
}
