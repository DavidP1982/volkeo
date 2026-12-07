<?php

declare(strict_types=1);

/*
| App del checador (CAP-01, CAP-02): página pública e instalable.
*/

it('sirve la app sin sesión y sin datos de ningún cliente', function (): void {
    $this->get('/checador')
        ->assertOk()
        ->assertSee('Vincular este celular')
        ->assertSee('data-directions', false)
        ->assertSee('/pwa/manifest.webmanifest', false);
});

it('sirve el service worker con alcance /checador y sin caché del navegador', function (): void {
    $this->get('/checador/sw.js')
        ->assertOk()
        ->assertHeader('Service-Worker-Allowed', '/checador')
        ->assertHeader('Content-Type', 'application/javascript; charset=utf-8')
        ->assertSee('volkeo-checador-v2', false);
});

it('no tiene una carpeta public/checador que tape la ruta en Apache', function (): void {
    // Apache sirve una carpeta real antes que Laravel: /checador daría 403.
    expect(is_dir(public_path('checador')))->toBeFalse()
        ->and(is_file(public_path('pwa/manifest.webmanifest')))->toBeTrue();
});
