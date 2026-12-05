<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Configuración de Pest
|--------------------------------------------------------------------------
|
| Las pruebas de tests/Feature usan la aplicación completa de Laravel
| (Tests\TestCase) y una base de datos limpia en cada prueba.
| Las pruebas de tests/Unit no cargan Laravel: son lógica pura.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');
