<?php

declare(strict_types=1);

/*
| Reglas de arquitectura que se verifican en cada cambio.
| Ver CLAUDE.md, sección "Reglas no negociables".
*/

arch('todo archivo PHP de la aplicación declara tipos estrictos')
    ->expect('App')
    ->toUseStrictTypes();

arch('no se dejan funciones de depuración en el código')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r', 'die', 'exit'])
    ->not->toBeUsed();

arch('los controladores no consultan la base de datos directamente')
    ->expect('App\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB');
