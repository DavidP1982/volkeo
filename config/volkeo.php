<?php

declare(strict_types=1);

/*
| Reglas comerciales de Volkeo (COM-02, COM-03). No hay secretos aquí: solo valores
| de negocio que se pueden ajustar por entorno.
*/

return [
    'trial' => [
        // Prueba gratuita: lo que ocurra primero (fase 0, COM-02).
        'days' => (int) env('VOLKEO_TRIAL_DAYS', 14),
        'hauls' => (int) env('VOLKEO_TRIAL_HAULS', 300),
    ],

    'credits' => [
        // Con saldo en cero la captura sigue en negativo hasta este límite (COM-03):
        // detener un acarreo en campo cuesta más que el adeudo.
        'overdraft' => (int) env('VOLKEO_CREDITS_OVERDRAFT', 100),
    ],
];
