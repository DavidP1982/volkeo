<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Enums;

/**
 * Señales que el sistema marca en un acarreo para que el residente lo revise.
 */
enum HaulFlag: string
{
    /** La ubicación GPS cayó fuera de la geocerca del sitio (CAP-03). */
    case OutsideGeofence = 'outside_geofence';

    /** El celular no mandó ubicación. */
    case NoLocation = 'no_location';

    /** El arco leyó un tag que no está en el catálogo (CAP-04). */
    case UnknownTag = 'unknown_tag';

    /** El checador eligió el camión de la lista porque el QR no se pudo leer. */
    case ManualTruck = 'manual_truck';

    /**
     * Texto que ve el usuario.
     */
    public function label(): string
    {
        return match ($this) {
            self::OutsideGeofence => 'Fuera de la geocerca',
            self::NoLocation => 'Sin ubicación',
            self::UnknownTag => 'Tag desconocido',
            self::ManualTruck => 'Camión elegido a mano',
        };
    }
}
