<?php

declare(strict_types=1);

use App\Domain\Hauls\Support\Volume;

it('calcula el volumen en centésimas sin errores de punto flotante', function (string $capacity, string $fill, string $expected): void {
    expect(Volume::of($capacity, $fill))->toBe($expected);
})->with([
    ['14.00', '100', '14.00'],
    ['14.00', '75', '10.50'],
    ['13.50', '75.00', '10.13'],
    ['7.00', '33.33', '2.33'],
    ['0.10', '50', '0.05'],
    ['30.00', '0.01', '0.00'],
]);
