<?php

declare(strict_types=1);

namespace App\Domain\Capture\Support;

use Illuminate\Support\Facades\DB;

/**
 * Averigua a qué cliente pertenece un dispositivo antes de que haya cliente activo.
 *
 * La API de dispositivos no tiene sesión: el cliente se deduce del propio
 * dispositivo. Esta clase solo devuelve el tenant_id, con Query Builder y sin
 * quitar el global scope de Eloquent (regla 1 de CLAUDE.md). Con ese id se
 * fija el cliente activo y el dispositivo se carga después con su scope normal.
 * Ver docs/adr/0007-dispositivos.md.
 */
final class DeviceDirectory
{
    /**
     * Cliente del dispositivo con ese identificador público, o null si no existe.
     */
    public function tenantIdForDevice(string $uuid): ?int
    {
        $tenantId = DB::table('devices')->where('uuid', $uuid)->value('tenant_id');

        return $tenantId === null ? null : (int) $tenantId;
    }

    /**
     * Cliente del dispositivo que tiene ese código de vinculación, o null si no existe.
     */
    public function tenantIdForPairingCode(string $code): ?int
    {
        $tenantId = DB::table('devices')
            ->where('pairing_code_hash', PairingCode::hash($code))
            ->value('tenant_id');

        return $tenantId === null ? null : (int) $tenantId;
    }
}
