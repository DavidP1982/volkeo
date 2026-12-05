<?php

declare(strict_types=1);

/*
| Regla 1 de CLAUDE.md: withoutGlobalScope(s) solo se permite en el módulo Platform,
| porque quitar el filtro de cliente fuera de ahí podría exponer datos de otro cliente.
*/

it('solo usa withoutGlobalScope(s) dentro del módulo Platform', function (): void {
    $appPath = dirname(__DIR__, 2).'/app';
    $allowed = $appPath.'/Domain/Platform/';

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appPath));
    $violations = [];

    foreach ($files as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $path = $file->getPathname();

        if (str_starts_with($path, $allowed)) {
            continue;
        }

        if (preg_match('/withoutGlobalScopes?\s*\(/', (string) file_get_contents($path)) === 1) {
            $violations[] = str_replace($appPath.'/', 'app/', $path);
        }
    }

    expect($violations)->toBe([]);
});
