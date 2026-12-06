<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Datos de ejemplo de desarrollo y del servidor de pruebas.
 * En producción no se siembra nada.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $this->call(DemoSeeder::class);
    }
}
