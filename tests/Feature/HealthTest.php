<?php

declare(strict_types=1);

it('responde en la ruta de salud que usa el monitoreo', function (): void {
    $this->get('/up')->assertOk();
});

it('envía la página de inicio al panel', function (): void {
    $this->get('/')->assertRedirect('/panel');
});
