<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Imports;

use RuntimeException;

/**
 * El archivo tiene errores y no se importó nada (CAT-08).
 *
 * La importación es todo o nada: si una fila falla, ninguna se guarda, para
 * que el usuario corrija el archivo y lo vuelva a subir sin duplicar nada.
 */
final class CatalogImportFailed extends RuntimeException
{
    /**
     * @param  list<array{row: int|null, message: string}>  $errors  Fila de Excel (nula si es del archivo) y mensaje.
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('El archivo tiene '.count($errors).' errores.');
    }

    /**
     * Error de todo el archivo (encabezados, vacío, demasiados renglones).
     */
    public static function file(string $message): self
    {
        return new self([['row' => null, 'message' => $message]]);
    }
}
