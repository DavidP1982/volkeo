<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Hauls\Actions\ExportHauls;
use App\Domain\Hauls\Exports\HaulsExport;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Maatwebsite\Excel\Facades\Excel;

/*
| Exportar acarreos a Excel y PDF (ACA-04).
*/

beforeEach(function (): void {
    $this->travelTo('2026-12-06 18:00:00');
    $this->resident = User::factory()->withRole(DefaultRole::Resident)->create();
    $this->tenant = $this->resident->tenant;

    $this->base = inTenant($this->tenant, function (): array {
        $site = Site::factory()->create(['name' => 'Banco Norte']);
        $truck = Truck::factory()->create(['economic_number' => 'C-101']);
        $material = Material::factory()->create(['name' => 'Tepetate']);
        $base = ['site_id' => $site->id, 'truck_id' => $truck->id, 'material_id' => $material->id];

        Haul::factory()->create($base + ['occurred_at' => now()->subHour(), 'volume' => '14.00']);
        Haul::factory()->create($base + ['occurred_at' => now()->subHours(2), 'volume' => '10.50']);
        Haul::factory()->create($base + ['occurred_at' => now()->subDays(30), 'volume' => '7.00']);

        return $base;
    });

    assignSites($this->resident, $this->base['site_id']);

    inTenant(Tenant::factory()->create(), fn () => Haul::factory()->create(['occurred_at' => now()->subHour()]));
});

it('descarga en Excel solo los acarreos filtrados del cliente y lo deja en la bitácora', function (): void {
    Excel::fake();

    $this->actingAs($this->resident)->get('/acarreos/exportar/excel?from=2026-12-01&to=2026-12-06')->assertOk();

    Excel::assertDownloaded('acarreos-2026-12-01-a-2026-12-06.xlsx', function (HaulsExport $export): bool {
        $rows = inTenant($this->tenant, fn () => $export->query()->get());

        return $rows->count() === 2
            && $export->map($rows->first())[4] === 'C-101'
            && $export->map($rows->first())[13] === 10.5;
    });

    expect(AuditEntry::query()->where('event', 'hauls_exported')->first()?->properties['rows'] ?? null)->toBe(2);
});

it('genera el PDF con totales', function (): void {
    $response = $this->actingAs($this->resident)->get('/acarreos/exportar/pdf?from=2026-12-01&to=2026-12-06')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect(substr((string) $response->getContent(), 0, 4))->toBe('%PDF');
});

it('no genera un PDF demasiado grande y sugiere Excel', function (): void {
    inTenant($this->tenant, fn () => Haul::factory()->count(ExportHauls::PDF_MAX_ROWS)->create($this->base + ['occurred_at' => now()->subMinutes(5)]));

    $this->actingAs($this->resident)->get('/acarreos/exportar/pdf')
        ->assertRedirect()
        ->assertSessionHasErrors('export');
});

it('no deja exportar al checador, que no tiene el permiso', function (): void {
    $checker = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Checker)->create();

    $this->actingAs($checker)->get('/acarreos/exportar/excel')->assertForbidden();
    $this->actingAs($checker)->get('/acarreos/exportar/pdf')->assertForbidden();
});
