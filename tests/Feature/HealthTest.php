<?php

declare(strict_types=1);

it('responde en la ruta de salud que usa el monitoreo', function (): void {
    $this->get('/up')->assertOk();
});

it('responde en la página de inicio', function (): void {
    $this->get('/')->assertOk();
});
