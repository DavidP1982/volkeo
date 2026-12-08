<?php

declare(strict_types=1);

namespace App\Domain\Billing\Exceptions;

use RuntimeException;

/**
 * Facturama rechazó la petición o no respondió (COM-05). El mensaje es el
 * que regresa Facturama (validaciones del SAT), apto para mostrar.
 */
final class FacturamaException extends RuntimeException {}
