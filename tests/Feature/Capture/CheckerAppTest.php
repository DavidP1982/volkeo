<?php

declare(strict_types=1);

/*
| App del checador (CAP-01, CAP-02): página pública e instalable.
*/

it('sirve la app sin sesión y sin datos de ningún cliente', function (): void {
    $this->get('/checador')
        ->assertOk()
        ->assertSee('Vincular este celular')
        ->assertSee('/checador/manifest.webmanifest', false);
});

it('sirve el service worker con alcance /checador y sin caché del navegador', function (): void {
    $this->get('/checador/sw.js')
        ->assertOk()
        ->assertHeader('Service-Worker-Allowed', '/checador')
        ->assertHeader('Content-Type', 'application/javascript; charset=utf-8')
        ->assertSee('volkeo-checador-v1', false);
});
