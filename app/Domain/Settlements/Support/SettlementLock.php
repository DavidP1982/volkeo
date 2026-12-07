<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Support;

use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Models\Settlement;
use Illuminate\Validation\ValidationException;

/**
 * Bloquea el corte para cambiar su estatus y confirma que sigue en el
 * estatus esperado (COR-03). Evita que dos personas lo muevan a la vez.
 */
final class SettlementLock
{
    /**
     * Lee el corte con bloqueo de escritura; debe llamarse dentro de una transacción.
     *
     * @param  list<SettlementStatus>  $allowed  Estatus desde los que se permite el cambio.
     *
     * @throws ValidationException Si el corte ya no está en uno de esos estatus.
     */
    public static function acquire(Settlement $settlement, array $allowed, string $message): Settlement
    {
        $locked = Settlement::query()->lockForUpdate()->findOrFail($settlement->id);

        if (! in_array($locked->status, $allowed, true)) {
            throw ValidationException::withMessages(['settlement' => $message]);
        }

        return $locked;
    }
}
