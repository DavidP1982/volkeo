<?php

declare(strict_types=1);

use Laravel\Fortify\Features;

/*
|--------------------------------------------------------------------------
| Laravel Fortify: inicio de sesión, recuperación de contraseña y 2FA
|--------------------------------------------------------------------------
|
| Requerimientos ACC-01, ACC-02 y ACC-03 de la fase 0. Fortify no trae
| pantallas: las vistas están en resources/views/auth y se registran en
| App\Providers\FortifyServiceProvider.
|
| El registro abierto de Fortify está apagado: los usuarios entran por
| invitación (ACC-05) y los clientes nuevos por el registro comercial (COM-01).
|
*/

return [
    'guard' => 'web',

    'passwords' => 'users',

    'username' => 'email',

    'email' => 'email',

    'lowercase_usernames' => true,

    // Pantalla a la que se llega después de iniciar sesión.
    'home' => '/panel',

    'prefix' => '',

    'domain' => null,

    'middleware' => ['web'],

    // Sin limitador "login": así Fortify usa su bloqueo propio (5 intentos fallidos
    // por correo + IP, ACC-03), que dispara el evento Lockout para avisar al usuario.
    'limiters' => [
        'two-factor' => 'two-factor',
    ],

    'views' => true,

    'features' => [
        Features::resetPasswords(),
        // Confirmación de correo del registro en línea (COM-01).
        Features::emailVerification(),
        Features::updatePasswords(),
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]),
    ],
];
