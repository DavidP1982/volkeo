<?php

declare(strict_types=1);

use App\Domain\Tenants\Models\Tenant;
use App\Support\Tenancy\Exceptions\MissingTenantException;
use App\Support\Tenancy\Exceptions\TenantMismatchException;
use App\Support\Tenancy\TenantContext;
use Tests\Fixtures\TenantOwnedRecord;

/*
| Aislamiento por cliente (SEG-03, regla 1 de CLAUDE.md).
| Estas pruebas protegen la garantía más importante de Volkeo:
| un cliente nunca ve ni modifica datos de otro.
*/

beforeEach(function (): void {
    TenantOwnedRecord::createTable();

    $this->context = app(TenantContext::class);
    $this->acme = Tenant::factory()->create(['name' => 'Constructora Acme']);
    $this->beta = Tenant::factory()->create(['name' => 'Minera Beta']);

    $this->context->run($this->acme, fn () => TenantOwnedRecord::create(['label' => 'acme-1']));
    $this->context->run($this->beta, fn () => TenantOwnedRecord::create(['label' => 'beta-1']));
});

it('solo devuelve los registros del cliente activo', function (): void {
    $labels = $this->context->run($this->acme, fn () => TenantOwnedRecord::pluck('label')->all());

    expect($labels)->toBe(['acme-1']);
});

it('no encuentra por id un registro de otro cliente', function (): void {
    $betaRecordId = $this->context->run($this->beta, fn () => TenantOwnedRecord::sole()->id);

    $found = $this->context->run($this->acme, fn () => TenantOwnedRecord::find($betaRecordId));

    expect($found)->toBeNull();
});

it('no devuelve nada si no hay cliente activo', function (): void {
    expect($this->context->has())->toBeFalse()
        ->and(TenantOwnedRecord::count())->toBe(0);
});

it('llena tenant_id con el cliente activo al crear', function (): void {
    $record = $this->context->run($this->acme, fn () => TenantOwnedRecord::create(['label' => 'acme-2']));

    expect($record->tenant_id)->toBe($this->acme->id);
});

it('impide crear un registro sin cliente activo', function (): void {
    TenantOwnedRecord::create(['label' => 'huérfano']);
})->throws(MissingTenantException::class);

it('impide crear un registro para otro cliente', function (): void {
    $this->context->run($this->acme, fn () => TenantOwnedRecord::create([
        'label' => 'intruso',
        'tenant_id' => $this->beta->id,
    ]));
})->throws(TenantMismatchException::class);

it('impide mover un registro a otro cliente', function (): void {
    $this->context->run($this->acme, function (): void {
        $record = TenantOwnedRecord::sole();
        $record->tenant_id = $this->beta->id;
        $record->save();
    });
})->throws(TenantMismatchException::class);

it('no permite actualizar en bloque registros de otro cliente', function (): void {
    $this->context->run($this->acme, fn () => TenantOwnedRecord::query()->update(['label' => 'cambiado']));

    $betaLabel = $this->context->run($this->beta, fn () => TenantOwnedRecord::sole()->label);

    expect($betaLabel)->toBe('beta-1');
});

it('restaura el cliente anterior al terminar run()', function (): void {
    $this->context->set($this->acme);

    $this->context->run($this->beta, fn () => null);

    expect($this->context->id())->toBe($this->acme->id);
});
