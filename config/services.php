<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Timbrado de CFDI 4.0 (COM-05), API Web de Facturama: el emisor es la
    // cuenta de Facturama (SINTELIX). Usuario y contraseña solo en el entorno.
    'facturama' => [
        'base_url' => env('FACTURAMA_BASE_URL', 'https://apisandbox.facturama.mx'),
        'user' => env('FACTURAMA_USER'),
        'password' => env('FACTURAMA_PASSWORD'),
        // Código postal del lugar de expedición (domicilio fiscal del emisor).
        'expedition_place' => env('FACTURAMA_EXPEDITION_PLACE'),
        'serie' => env('FACTURAMA_SERIE', 'VK'),
        // Catálogos del SAT: servicio de software (81112101), unidad de servicio (E48).
        'product_code' => env('FACTURAMA_PRODUCT_CODE', '81112101'),
        'unit_code' => env('FACTURAMA_UNIT_CODE', 'E48'),
        // Forma de pago: 04 tarjeta de crédito, 28 débito, 01 efectivo (OXXO).
        'payment_form' => env('FACTURAMA_PAYMENT_FORM', '04'),
        'timeout' => (int) env('FACTURAMA_TIMEOUT', 20),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
