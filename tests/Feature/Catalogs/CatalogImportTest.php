<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Catalogs\Enums\CatalogImportType;
use App\Domain\Catalogs\Enums\MaterialUnit;
use App\Domain\Catalogs\Imports\CatalogTemplate;
use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

/*
| Importación de catálogos desde Excel (CAT-08).
*/

/**
 * Arma un .xlsx real con los encabezados de la plantilla (o los dados) y las filas.
 *
 * @param  list<list<mixed>>  $rows
 * @param  list<string>|null  $headings
 */
function catalogXlsx(CatalogImportType $type, array $rows, ?array $headings = null): UploadedFile
{
    $export = $headings === null
        ? new CatalogTemplate($type, $rows)
        : new class($headings, $rows) implements Maatwebsite\Excel\Concerns\FromArray, Maatwebsite\Excel\Concerns\WithHeadings
        {
            /**
             * @param  list<string>  $headings
             * @param  list<list<mixed>>  $rows
             */
            public function __construct(private array $headings, private array $rows) {}

            /** @return list<list<mixed>> */
            public function array(): array
            {
                return $this->rows;
            }

            /** @return list<string> */
            public function headings(): array
            {
                return $this->headings;
            }
        };

    return UploadedFile::fake()->createWithContent($type->value.'.xlsx', Excel::raw($export, ExcelFormat::XLSX));
}

beforeEach(function (): void {
    $this->manager = User::factory()->withRole(DefaultRole::OperationsManager)->create();
    $this->tenant = $this->manager->tenant;
});

it('crea y actualiza materiales, y lo registra en la bitácora', function (): void {
    inTenant($this->tenant, fn () => Material::factory()->create(['name' => 'Grava', 'density' => null]));

    $file = catalogXlsx(CatalogImportType::Materials, [
        ['grava', 'm³', 1.6, ''],
        ['Arena', 'toneladas', '', 'No'],
        [null, null, null, null],
    ]);

    $this->actingAs($this->manager)
        ->post('/catalogos/importar', ['type' => 'materiales', 'file' => $file])
        ->assertRedirect('/catalogos/importar')
        ->assertSessionHas('status', 'Materiales importados: 1 nuevos, 1 actualizados y 0 sin cambios.');

    [$gravel, $sand] = inTenant($this->tenant, fn () => [
        Material::query()->where('name', 'Grava')->sole(),
        Material::query()->where('name', 'Arena')->sole(),
    ]);

    expect($gravel->density)->toBe('1.600')
        ->and($gravel->unit)->toBe(MaterialUnit::CubicMeters)
        ->and($sand->unit)->toBe(MaterialUnit::Tonnes)
        ->and($sand->is_active)->toBeFalse()
        ->and(AuditEntry::query()->where('event', 'catalog_imported')->exists())->toBeTrue()
        ->and(AuditEntry::query()->where('event', 'material_created')->exists())->toBeTrue();
});

it('no guarda nada si una fila tiene errores y los reporta por fila', function (): void {
    $file = catalogXlsx(CatalogImportType::Materials, [
        ['Tepetate', 'm3', '', ''],
        ['Grava', 'kilos', '-1', ''],
        ['tepetate', 'm3', '', ''],
    ]);

    $this->actingAs($this->manager)
        ->post('/catalogos/importar', ['type' => 'materiales', 'file' => $file])
        ->assertRedirect('/catalogos/importar')
        ->assertSessionHas('import_errors', function (array $errors): bool {
            $rows = array_column($errors, 'row');

            return in_array(3, $rows, true) && in_array(4, $rows, true) && ! in_array(2, $rows, true);
        });

    expect(inTenant($this->tenant, fn () => Material::query()->count()))->toBe(0);
});

it('importa camiones con transportista y material por nombre, y cuida placas repetidas', function (): void {
    [$carrier, $material] = inTenant($this->tenant, fn () => [
        Carrier::factory()->create(['name' => 'Transportes Ruiz']),
        Material::factory()->create(['name' => 'Tepetate']),
    ]);

    $file = catalogXlsx(CatalogImportType::Trucks, [
        ['c-101', 'jal-12 34', 14, '-0.5', 'ab3102f', 'transportes ruiz', 'TEPETATE', 'Sí'],
        ['C-102', 'JAL5678', '7', '', '', '', '', ''],
    ]);

    $this->actingAs($this->manager)
        ->post('/catalogos/importar', ['type' => 'camiones', 'file' => $file])
        ->assertSessionHas('status');

    $truck = inTenant($this->tenant, fn () => Truck::query()->where('economic_number', 'C-101')->sole());

    expect($truck->plate)->toBe('JAL1234')
        ->and($truck->tag)->toBe('AB3102F')
        ->and($truck->capacity)->toBe('14.00')
        ->and($truck->capacity_adjustment)->toBe('-0.50')
        ->and($truck->carrier_id)->toBe($carrier->id)
        ->and($truck->material_id)->toBe($material->id);

    // Otra vez, ahora con una placa que ya es del C-101 y un transportista que no existe.
    $file = catalogXlsx(CatalogImportType::Trucks, [
        ['C-103', 'JAL1234', 10, '', '', 'Fletes Sur', '', ''],
    ]);

    $this->actingAs($this->manager)
        ->post('/catalogos/importar', ['type' => 'camiones', 'file' => $file])
        ->assertSessionHas('import_errors', fn (array $errors): bool => count($errors) === 2);

    expect(inTenant($this->tenant, fn () => Truck::query()->count()))->toBe(2);
});

it('al actualizar conserva lo guardado en las celdas vacías', function (): void {
    $truck = inTenant($this->tenant, fn () => Truck::factory()->create(['economic_number' => 'C-200', 'plate' => 'ABC1234', 'tag' => 'TAG0001']));

    $file = catalogXlsx(CatalogImportType::Trucks, [
        ['c-200', '', 20, '', '', '', '', ''],
    ]);

    $this->actingAs($this->manager)
        ->post('/catalogos/importar', ['type' => 'camiones', 'file' => $file])
        ->assertSessionHas('status', 'Camiones importados: 0 nuevos, 1 actualizados y 0 sin cambios.');

    $truck = inTenant($this->tenant, fn () => $truck->fresh());

    expect($truck->capacity)->toBe('20.00')
        ->and($truck->plate)->toBe('ABC1234')
        ->and($truck->tag)->toBe('TAG0001');
});

it('importa choferes ligados a su transportista', function (): void {
    $carrier = inTenant($this->tenant, fn () => Carrier::factory()->create(['name' => 'Fletes Sur']));

    $file = catalogXlsx(CatalogImportType::Drivers, [
        ['Juan Pérez', 'Fletes Sur', 'LIC-1', '3312345678', ''],
    ]);

    $this->actingAs($this->manager)
        ->post('/catalogos/importar', ['type' => 'choferes', 'file' => $file])
        ->assertSessionHas('status');

    $driver = inTenant($this->tenant, fn () => Driver::query()->sole());

    expect($driver->carrier_id)->toBe($carrier->id)
        ->and($driver->is_active)->toBeTrue();
});

it('avisa si faltan columnas obligatorias', function (): void {
    $file = catalogXlsx(CatalogImportType::Carriers, [['Fletes Sur']], ['Razón social']);

    $this->actingAs($this->manager)
        ->post('/catalogos/importar', ['type' => 'transportistas', 'file' => $file])
        ->assertSessionHas('import_errors', fn (array $errors): bool => $errors[0]['row'] === null
            && str_contains($errors[0]['message'], 'Nombre'));
});

it('rechaza archivos que no son de Excel', function (): void {
    $this->actingAs($this->manager)
        ->post('/catalogos/importar', [
            'type' => 'materiales',
            'file' => UploadedFile::fake()->createWithContent('materiales.csv', "Nombre,Unidad\nGrava,m3\n"),
        ])
        ->assertSessionHasErrors('file');

    expect(inTenant($this->tenant, fn () => Material::query()->count()))->toBe(0);
});

it('no ve ni usa registros de otro cliente', function (): void {
    inTenant(Tenant::factory()->create(), function (): void {
        Carrier::factory()->create(['name' => 'Ajeno SA']);
        Material::factory()->create(['name' => 'Grava', 'density' => '2.000']);
    });

    $this->actingAs($this->manager)
        ->post('/catalogos/importar', ['type' => 'choferes', 'file' => catalogXlsx(CatalogImportType::Drivers, [['Luis', 'Ajeno SA', '', '', '']])])
        ->assertSessionHas('import_errors');

    $this->actingAs($this->manager)
        ->post('/catalogos/importar', ['type' => 'materiales', 'file' => catalogXlsx(CatalogImportType::Materials, [['Grava', 'm3', '1.5', '']])])
        ->assertSessionHas('status', 'Materiales importados: 1 nuevos, 0 actualizados y 0 sin cambios.');

    expect(inTenant($this->tenant, fn () => Material::query()->sole()->density))->toBe('1.500');
});

it('descarga la plantilla y muestra la pantalla a quien puede dar de alta', function (): void {
    $this->actingAs($this->manager)->get('/catalogos/importar')->assertOk()->assertSee('Descargar plantilla');

    $this->actingAs($this->manager)
        ->get('/catalogos/importar/camiones/plantilla')
        ->assertOk()
        ->assertDownload('plantilla-camiones.xlsx');

    $this->actingAs($this->manager)->get('/catalogos/importar/sitios/plantilla')->assertNotFound();
});

it('prohíbe importar al checador', function (): void {
    $checker = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Checker)->create();

    $this->actingAs($checker)->get('/catalogos/importar')->assertForbidden();
    $this->actingAs($checker)->get('/catalogos/importar/materiales/plantilla')->assertForbidden();
    $this->actingAs($checker)
        ->post('/catalogos/importar', ['type' => 'materiales', 'file' => catalogXlsx(CatalogImportType::Materials, [['Grava', 'm3', '', '']])])
        ->assertForbidden();
});
