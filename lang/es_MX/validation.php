<?php

declare(strict_types=1);

/*
| Mensajes de validación en español de México.
| Los que falten se muestran en inglés (idioma de respaldo); agrégalos aquí cuando aparezcan.
*/

return [
    'boolean' => ':Attribute debe ser sí o no.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'decimal' => ':Attribute debe ser un número con hasta :decimal decimales.',
    'different' => ':Attribute y :other deben ser distintos.',
    'email' => ':Attribute debe ser un correo válido.',
    'enum' => ':Attribute elegido no es válido.',
    'exists' => ':Attribute elegido no es válido.',
    'gt' => [
        'numeric' => ':Attribute debe ser mayor que :value.',
    ],
    'integer' => ':Attribute debe ser un número entero.',
    'max' => [
        'numeric' => ':Attribute no debe ser mayor que :max.',
        'string' => ':Attribute no debe tener más de :max caracteres.',
    ],
    'min' => [
        'string' => ':Attribute debe tener al menos :min caracteres.',
    ],
    'password' => [
        'letters' => ':Attribute debe tener al menos una letra.',
        'mixed' => ':Attribute debe tener mayúsculas y minúsculas.',
        'numbers' => ':Attribute debe tener al menos un número.',
        'symbols' => ':Attribute debe tener al menos un símbolo.',
        'uncompromised' => 'Esta contraseña apareció en una filtración de datos. Elige otra.',
    ],
    'regex' => 'El formato de :attribute no es válido.',
    'required' => ':Attribute es obligatorio.',
    'string' => ':Attribute debe ser texto.',
    'unique' => ':Attribute ya está registrado.',

    'attributes' => [
        'email' => 'el correo',
        'password' => 'la contraseña',
        'code' => 'el código',
        'recovery_code' => 'el código de recuperación',
        'name' => 'el nombre',
        'type' => 'el tipo',
        'site_id' => 'el sitio',
        'user_id' => 'el checador',
        'reason' => 'el motivo',
        'correction_reason' => 'el motivo de la corrección',
        'fill_percentage' => 'el llenado',
        'truck_id' => 'el camión',
        'material_id' => 'el material',
        'route_id' => 'la ruta',
        'direction' => 'el sentido',
        'address' => 'el domicilio',
        'postal_code' => 'el código postal',
        'city' => 'la ciudad',
        'state' => 'el estado',
        'unit' => 'la unidad',
        'density' => 'la densidad',
        'legal_name' => 'la razón social',
        'rfc' => 'el RFC',
        'contact_name' => 'el contacto',
        'phone' => 'el teléfono',
        'bank_account' => 'la CLABE',
        'carrier_id' => 'el transportista',
        'license_number' => 'la licencia',
        'origin_site_id' => 'el origen',
        'destination_site_id' => 'el destino',
        'distance_km' => 'la distancia',
    ],
];
