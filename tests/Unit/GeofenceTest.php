<?php

declare(strict_types=1);

use App\Domain\Catalogs\Support\Geofence;

/*
| Punto dentro de la geocerca (CAT-02).
*/

$square = [[20.0, -103.0], [20.0, -102.0], [21.0, -102.0], [21.0, -103.0]];

it('detecta un punto dentro del polígono', function () use ($square): void {
    expect(Geofence::contains($square, 20.5, -102.5))->toBeTrue();
});

it('detecta un punto fuera del polígono', function () use ($square): void {
    expect(Geofence::contains($square, 22.0, -102.5))->toBeFalse()
        ->and(Geofence::contains($square, 20.5, -104.0))->toBeFalse();
});

it('funciona con polígonos cóncavos', function (): void {
    // Forma de "U": el hueco central queda fuera.
    $u = [[0, 0], [0, 3], [3, 3], [3, 2], [1, 2], [1, 1], [3, 1], [3, 0]];

    expect(Geofence::contains($u, 2.0, 1.5))->toBeFalse()
        ->and(Geofence::contains($u, 0.5, 1.5))->toBeTrue();
});

it('no acepta polígonos de menos de 3 puntos', function (): void {
    expect(Geofence::contains([[0, 0], [1, 1]], 0.5, 0.5))->toBeFalse();
});
