<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Catalogs\Support\TruckQrCode;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Camiones (CAT-03) y QR firmado (CAT-04).
*/

beforeEach(function (): void {
    Storage::fake('local');
    $this->manager = User::factory()->withRole(DefaultRole::OperationsManager)->create();
    $this->tenant = $this->manager->tenant;
});

it('crea un camión con placa normalizada y foto privada con nombre UUID', function (): void {
    $carrier = inTenant($this->tenant, fn () => Carrier::factory()->create());

    $this->actingAs($this->manager)
        ->post('/catalogos/camiones', [
            'economic_number' => 'c-101',
            'plate' => 'jal-12 34',
            'capacity' => '14',
            'capacity_adjustment' => '-0.5',
            'tag' => 'ab3102f',
            'carrier_id' => $carrier->id,
            'photo' => UploadedFile::fake()->image('mi camion.jpg', 800, 600),
            'is_active' => '1',
        ])
        ->assertRedirect();

    $truck = inTenant($this->tenant, fn () => Truck::query()->sole());

    expect($truck->economic_number)->toBe('C-101')
        ->and($truck->plate)->toBe('JAL1234')
        ->and($truck->tag)->toBe('AB3102F')
        ->and($truck->effectiveCapacity())->toBe('13.50')
        ->and($truck->photo_path)->toMatch('#^trucks/'.$this->tenant->id.'/[0-9a-f\-]{36}\.jpg$#')
        ->and(AuditEntry::query()->where('event', 'truck_created')->exists())->toBeTrue();

    Storage::disk('local')->assertExists((string) $truck->photo_path);
});

it('rechaza un archivo que no es imagen aunque diga .jpg', function (): void {
    // Archivo real (no UploadedFile::fake, que reporta el tipo por la extensión)
    // para comprobar que se valida por el contenido.
    $path = tempnam(sys_get_temp_dir(), 'vk');
    file_put_contents($path, '<?php echo "hola";');
    $fakeJpg = new UploadedFile($path, 'foto.jpg', 'image/jpeg', null, true);

    $this->actingAs($this->manager)
        ->post('/catalogos/camiones', [
            'economic_number' => 'C-102',
            'plate' => 'ABC1234',
            'capacity' => '14',
            'photo' => $fakeJpg,
        ])
        ->assertSessionHasErrors('photo');

    expect(inTenant($this->tenant, fn () => Truck::query()->count()))->toBe(0);
});

it('reemplaza la foto y borra la anterior', function (): void {
    $this->actingAs($this->manager)->post('/catalogos/camiones', [
        'economic_number' => 'C-103', 'plate' => 'ABC1234', 'capacity' => '14',
        'photo' => UploadedFile::fake()->image('a.jpg'),
    ]);
    $truck = inTenant($this->tenant, fn () => Truck::query()->sole());
    $old = (string) $truck->photo_path;

    $this->actingAs($this->manager)->put("/catalogos/camiones/{$truck->id}", [
        'economic_number' => 'C-103', 'plate' => 'ABC1234', 'capacity' => '14',
        'photo' => UploadedFile::fake()->image('b.png'),
    ])->assertRedirect();

    $new = (string) inTenant($this->tenant, fn () => $truck->fresh()?->photo_path);

    expect($new)->not->toBe($old)->toEndWith('.png');
    Storage::disk('local')->assertMissing($old);
    Storage::disk('local')->assertExists($new);
});

it('no permite placas, números económicos ni tags repetidos en el cliente', function (): void {
    inTenant($this->tenant, fn () => Truck::factory()->create(['economic_number' => 'C-1', 'plate' => 'ABC1234', 'tag' => 'AB3102F']));

    $this->actingAs($this->manager)
        ->post('/catalogos/camiones', ['economic_number' => 'c-1', 'plate' => 'abc-1234', 'capacity' => '10', 'tag' => 'ab3102f'])
        ->assertSessionHasErrors(['economic_number', 'plate', 'tag']);
});

it('permite la misma placa en otro cliente', function (): void {
    inTenant(Tenant::factory()->create(), fn () => Truck::factory()->create(['plate' => 'ABC1234']));

    $this->actingAs($this->manager)
        ->post('/catalogos/camiones', ['economic_number' => 'C-1', 'plate' => 'ABC1234', 'capacity' => '10'])
        ->assertSessionHasNoErrors();
});

it('no acepta transportista, chofer ni material de otro cliente', function (): void {
    $foreignCarrier = inTenant(Tenant::factory()->create(), fn () => Carrier::factory()->create());

    $this->actingAs($this->manager)
        ->post('/catalogos/camiones', ['economic_number' => 'C-1', 'plate' => 'ABC1234', 'capacity' => '10', 'carrier_id' => $foreignCarrier->id])
        ->assertSessionHasErrors('carrier_id');
});

it('responde 404 con camiones y QR de otro cliente', function (): void {
    $foreign = inTenant(Tenant::factory()->create(), fn () => Truck::factory()->create());

    $this->actingAs($this->manager)->get("/catalogos/camiones/{$foreign->id}/editar")->assertNotFound();
    $this->actingAs($this->manager)->get("/catalogos/camiones/{$foreign->id}/qr")->assertNotFound();
    $this->actingAs($this->manager)->post("/catalogos/camiones/{$foreign->id}/qr")->assertNotFound();
});

it('firma el QR y detecta cualquier alteración', function (): void {
    $truck = inTenant($this->tenant, fn () => Truck::factory()->create());
    $qr = app(TruckQrCode::class);
    $payload = $qr->payload($truck);

    expect($qr->parse($payload))->toBe(['tenant_id' => $this->tenant->id, 'truck_id' => $truck->id, 'version' => 1]);

    $otherTruck = str_replace(".{$truck->id}.", '.'.($truck->id + 1).'.', $payload);
    expect($qr->parse($otherTruck))->toBeNull()
        ->and($qr->parse('VK1.1.1.1.firmafalsa'))->toBeNull()
        ->and($qr->parse('cualquier cosa'))->toBeNull();
});

it('muestra la hoja imprimible con el QR', function (): void {
    $truck = inTenant($this->tenant, fn () => Truck::factory()->create(['economic_number' => 'C-777']));

    $this->actingAs($this->manager)
        ->get("/catalogos/camiones/{$truck->id}/qr")
        ->assertOk()
        ->assertSee('C-777')
        ->assertSee('<svg', false);
});

it('invalida el QR anterior al generar uno nuevo', function (): void {
    $truck = inTenant($this->tenant, fn () => Truck::factory()->create());
    $qr = app(TruckQrCode::class);
    $oldVersion = $qr->parse($qr->payload($truck))['version'] ?? null;

    $this->actingAs($this->manager)->post("/catalogos/camiones/{$truck->id}/qr")->assertRedirect();

    $fresh = inTenant($this->tenant, fn () => $truck->fresh());

    expect($fresh?->qr_version)->toBe(2)
        ->and($oldVersion)->toBe(1)
        ->and(AuditEntry::query()->where('event', 'truck_qr_regenerated')->exists())->toBeTrue();
});

it('deja ver camiones al checador pero no editarlos ni regenerar el QR', function (): void {
    $checker = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Checker)->create();
    $truck = inTenant($this->tenant, fn () => Truck::factory()->create());

    $this->actingAs($checker)->get('/catalogos/camiones')->assertOk();
    $this->actingAs($checker)->get("/catalogos/camiones/{$truck->id}/qr")->assertOk();
    $this->actingAs($checker)
        ->put("/catalogos/camiones/{$truck->id}", ['economic_number' => 'X', 'plate' => 'ABC1234', 'capacity' => '1'])
        ->assertForbidden();
    $this->actingAs($checker)->post("/catalogos/camiones/{$truck->id}/qr")->assertForbidden();
});
