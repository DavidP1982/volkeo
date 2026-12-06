<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Enums;

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Truck;
use Illuminate\Database\Eloquent\Model;

/**
 * Catálogos que se pueden importar desde Excel (CAT-08).
 *
 * Sitios y rutas quedan fuera: el sitio necesita su geocerca dibujada en el
 * mapa y la ruta une dos sitios, así que se capturan en pantalla. El valor
 * del enum es el que va en la URL.
 */
enum CatalogImportType: string
{
    case Materials = 'materiales';
    case Carriers = 'transportistas';
    case Drivers = 'choferes';
    case Trucks = 'camiones';

    /**
     * Nombre para mostrar.
     */
    public function label(): string
    {
        return match ($this) {
            self::Materials => 'Materiales',
            self::Carriers => 'Transportistas',
            self::Drivers => 'Choferes',
            self::Trucks => 'Camiones',
        };
    }

    /**
     * Modelo del catálogo, para revisar permisos con su Policy.
     *
     * @return class-string<Model>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::Materials => Material::class,
            self::Carriers => Carrier::class,
            self::Drivers => Driver::class,
            self::Trucks => Truck::class,
        };
    }

    /**
     * Columnas de la plantilla en orden: encabezado => [campo, obligatorio, ayuda].
     *
     * El encabezado se compara sin acentos ni mayúsculas, así que "Teléfono"
     * y "telefono" son la misma columna. La primera columna es la llave con
     * la que se busca si el registro ya existe.
     *
     * @return array<string, array{0: string, 1: bool, 2: string}>
     */
    public function columns(): array
    {
        $active = ['is_active', false, 'Sí o No. Vacío: Sí al crear y sin cambio al actualizar.'];

        return match ($this) {
            self::Materials => [
                'Nombre' => ['name', true, 'Si ya existe un material con ese nombre, se actualiza.'],
                'Unidad' => ['unit', true, 'm3 o t.'],
                'Densidad' => ['density', false, 'Toneladas por m³, por ejemplo 1.65.'],
                'Activo' => $active,
            ],
            self::Carriers => [
                'Nombre' => ['name', true, 'Si ya existe un transportista con ese nombre, se actualiza.'],
                'Razón social' => ['legal_name', false, ''],
                'RFC' => ['rfc', false, '12 o 13 caracteres.'],
                'Contacto' => ['contact_name', false, ''],
                'Teléfono' => ['phone', false, '10 a 13 dígitos, con + opcional.'],
                'Correo' => ['email', false, ''],
                'Activo' => $active,
            ],
            self::Drivers => [
                'Nombre' => ['name', true, 'Si ya existe un chofer con ese nombre, se actualiza.'],
                'Transportista' => ['carrier', false, 'Nombre de un transportista ya registrado.'],
                'Licencia' => ['license_number', false, ''],
                'Teléfono' => ['phone', false, '10 a 13 dígitos, con + opcional.'],
                'Activo' => $active,
            ],
            self::Trucks => [
                'Número económico' => ['economic_number', true, 'Si ya existe un camión con ese número, se actualiza.'],
                'Placa' => ['plate', true, 'Obligatoria al crear. Sin espacios ni guiones, 5 a 10 caracteres.'],
                'Capacidad m3' => ['capacity', true, 'Obligatoria al crear. Metros cúbicos, por ejemplo 14.'],
                'Ajuste m3' => ['capacity_adjustment', false, 'Positivo o negativo, de -50 a 50.'],
                'Tag' => ['tag', false, 'Tag RFID del arco, 4 a 40 caracteres.'],
                'Transportista' => ['carrier', false, 'Nombre de un transportista ya registrado.'],
                'Material' => ['material', false, 'Nombre de un material ya registrado.'],
                'Activo' => $active,
            ],
        };
    }
}
