<?php

declare(strict_types=1);

/*
| Reglas comerciales de Volkeo (COM-02). No hay secretos aquí: solo valores
| de negocio que se pueden ajustar por entorno.
*/

return [
    'trial' => [
        // Prueba gratuita: lo que ocurra primero (fase 0, COM-02).
        'days' => (int) env('VOLKEO_TRIAL_DAYS', 14),
        'hauls' => (int) env('VOLKEO_TRIAL_HAULS', 300),
    ],
];
