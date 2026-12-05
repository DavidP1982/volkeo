<?php

declare(strict_types=1);

/*
| Mensajes de validación en español de México.
| Los que falten se muestran en inglés (idioma de respaldo); agrégalos aquí cuando aparezcan.
*/

return [
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'email' => ':Attribute debe ser un correo válido.',
    'max' => [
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
    'required' => ':Attribute es obligatorio.',
    'string' => ':Attribute debe ser texto.',

    'attributes' => [
        'email' => 'el correo',
        'password' => 'la contraseña',
        'code' => 'el código',
        'recovery_code' => 'el código de recuperación',
    ],
];
