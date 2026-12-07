<?php

declare(strict_types=1);

use App\Domain\Capture\Models\Device;
use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Catalogs\Support\TruckQrCode;
use App\Domain\Hauls\Enums\HaulDirection;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Models\HaulEvent;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/*
| Registro de acarreos desde la app del checador (CAP-01, 02, 03).
*/

beforeEach(function (): void {
    Storage::fake('local');
    $this->tenant = Tenant::factory()->create();
    $this->checker = User::factory()->forTenant($this->tenant)->create();

    [$this->device, $this->truck, $this->material] = inTenant($this->tenant, function () {
        // Cuadro alrededor de (20.0, -103.0).
        $site = Site::factory()->create(['geofence' => [[19.99, -103.01], [19.99, -102.99], [20.01, -102.99], [20.01, -103.01]]]);
        $carrier = Carrier::factory()->create();
        $truck = Truck::factory()->create(['capacity' => '14.00', 'capacity_adjustment' => '-0.50', 'carrier_id' => $carrier->id]);
        $device = Device::factory()->active('k1')->create(['site_id' => $site->id, 'user_id' => $this->checker->id]);

        return [$device, $truck, Material::factory()->create()];
    });
});

/**
 * Datos de un acarreo válido; $overrides reemplaza campos.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function haulInput(array $overrides = []): array
{
    return array_merge([
        'client_uuid' => (string) Str::uuid(),
        'occurred_at' => now()->subMinutes(10)->toIso8601String(),
        'qr' => app(TruckQrCode::class)->payload(test()->truck),
        'material_id' => test()->material->id,
        'fill_percentage' => 75,
        'latitude' => 20.0,
        'longitude' => -103.0,
        'accuracy' => 8,
    ], $overrides);
}

/**
 * Envía un lote de acarreos firmado por el dispositivo de prueba.
 *
 * @param  array<string, mixed>  ...$hauls
 */
function sendHauls(array ...$hauls): Illuminate\Testing\TestResponse
{
    return deviceCall(test()->device, 'k1', 'POST', '/api/device/v1/hauls', ['hauls' => $hauls]);
}

it('registra un acarreo con camión del QR, volumen calculado y su historial', function (): void {
    $this->freezeTime();
    $input = haulInput();

    sendHauls($input)->assertOk()
        ->assertJsonPath('results.0.status', 'created')
        ->assertJsonPath('results.0.volume', '10.13');

    $haul = inTenant($this->tenant, fn () => Haul::query()->sole());

    // 13.50 m³ efectivos × 75 % = 10.125 → 10.13
    expect($haul->truck_id)->toBe($this->truck->id)
        ->and($haul->carrier_id)->toBe($this->truck->carrier_id)
        ->and($haul->capacity)->toBe('13.50')
        ->and($haul->volume)->toBe('10.13')
        ->and($haul->inside_geofence)->toBeTrue()
        ->and($haul->flags)->toBeNull()
        ->and($haul->user_id)->toBe($this->checker->id)
        ->and($haul->occurred_at->utc()->toIso8601String())->toBe(now()->subMinutes(10)->utc()->startOfSecond()->toIso8601String());

    $event = inTenant($this->tenant, fn () => HaulEvent::query()->sole());
    expect($event->action)->toBe(HaulEvent::CREATED)
        ->and($event->device_id)->toBe($this->device->id)
        ->and($event->after['volume'] ?? null)->toBe('10.13');
});

it('devuelve el mismo acarreo al reenviar el mismo client_uuid sin duplicar ni cambiarlo', function (): void {
    $input = haulInput();

    $first = sendHauls($input)->json('results.0.id');
    $this->travel(1)->seconds();

    sendHauls(array_merge($input, ['fill_percentage' => 100]))
        ->assertOk()
        ->assertJsonPath('results.0.status', 'duplicate')
        ->assertJsonPath('results.0.id', $first);

    expect(inTenant($this->tenant, fn () => Haul::query()->count()))->toBe(1)
        ->and(inTenant($this->tenant, fn () => Haul::query()->sole()->fill_percentage))->toBe('75.00');
});

it('marca el acarreo fuera de la geocerca o sin ubicación, sin rechazarlo', function (): void {
    sendHauls(
        haulInput(['latitude' => 21.5, 'longitude' => -103.0]),
        haulInput(['latitude' => null, 'longitude' => null]),
    )->assertOk()
        ->assertJsonPath('results.0.status', 'created')
        ->assertJsonPath('results.0.flags', ['outside_geofence'])
        ->assertJsonPath('results.1.flags', ['no_location']);

    expect(inTenant($this->tenant, fn () => Haul::query()->where('inside_geofence', false)->count()))->toBe(1);
});

it('rechaza un QR alterado, de otro cliente o reemplazado, sin detener el resto del lote', function (): void {
    $foreignTruck = inTenant(Tenant::factory()->create(), fn () => Truck::factory()->create());
    $qr = app(TruckQrCode::class);
    $oldQr = $qr->payload($this->truck);
    inTenant($this->tenant, function (): void {
        $this->truck->qr_version = 2;
        $this->truck->save();
    });

    sendHauls(
        haulInput(['qr' => substr($qr->payload($this->truck), 0, -2).'xx']),
        haulInput(['qr' => $qr->payload($foreignTruck)]),
        haulInput(['qr' => $oldQr]),
        haulInput(['qr' => $qr->payload($this->truck)]),
    )->assertOk()
        ->assertJsonPath('results.0.status', 'invalid')
        ->assertJsonPath('results.1.status', 'invalid')
        ->assertJsonPath('results.2.status', 'invalid')
        ->assertJsonPath('results.3.status', 'created')
        ->assertJsonPath('created', 1);
});

it('acepta el camión elegido a mano y lo marca', function (): void {
    sendHauls(haulInput(['qr' => null, 'truck_id' => $this->truck->id]))
        ->assertJsonPath('results.0.status', 'created')
        ->assertJsonPath('results.0.flags', ['manual_truck']);
});

it('rechaza material o camión de otro cliente y fechas fuera de rango', function (): void {
    [$foreignMaterial, $foreignTruck] = inTenant(Tenant::factory()->create(), fn () => [Material::factory()->create(), Truck::factory()->create()]);

    sendHauls(
        haulInput(['material_id' => $foreignMaterial->id]),
        haulInput(['qr' => null, 'truck_id' => $foreignTruck->id]),
        haulInput(['occurred_at' => now()->addHour()->toIso8601String()]),
        haulInput(['occurred_at' => now()->subDays(40)->toIso8601String()]),
        haulInput(['fill_percentage' => 120]),
    )->assertOk()
        ->assertJsonPath('created', 0)
        ->assertJsonStructure(['results' => [['errors' => ['material_id']], ['errors' => ['truck_id']], ['errors' => ['occurred_at']], ['errors' => ['occurred_at']], ['errors' => ['fill_percentage']]]]);

    expect(inTenant($this->tenant, fn () => Haul::query()->count()))->toBe(0);
});

it('sube la foto validando el contenido y sin duplicarla al reintentar', function (): void {
    $input = haulInput();
    sendHauls($input);

    $image = imagecreatetruecolor(40, 30);
    ob_start();
    imagejpeg($image);
    $jpeg = (string) ob_get_clean();
    $uri = "/api/device/v1/hauls/{$input['client_uuid']}/photo";

    deviceCall($this->device, 'k1', 'POST', $uri, $jpeg, contentType: 'image/jpeg')->assertCreated();
    $this->travel(1)->seconds();
    deviceCall($this->device, 'k1', 'POST', $uri, $jpeg, contentType: 'image/jpeg')->assertOk()->assertJsonPath('status', 'duplicate');
    deviceCall($this->device, 'k1', 'POST', $uri, '<?php echo 1;', contentType: 'image/jpeg')->assertUnprocessable();

    $haul = inTenant($this->tenant, fn () => Haul::query()->with('photos')->sole());
    $photo = $haul->photos->sole();

    expect($photo->path)->toMatch('#^hauls/'.$this->tenant->id.'/\d{4}/\d{2}/[0-9a-f\-]{36}\.jpg$#')
        ->and(inTenant($this->tenant, fn () => HaulEvent::query()->where('action', HaulEvent::PHOTO_ADDED)->count()))->toBe(1);
    Storage::disk('local')->assertExists($photo->path);
});

it('no deja subir fotos a acarreos de otro dispositivo', function (): void {
    $input = haulInput();
    sendHauls($input);
    $other = inTenant($this->tenant, fn () => Device::factory()->active('k2')->create(['site_id' => $this->device->site_id]));

    deviceCall($other, 'k2', 'POST', "/api/device/v1/hauls/{$input['client_uuid']}/photo", 'x', contentType: 'image/jpeg')
        ->assertNotFound();
});

it('nunca borra un acarreo', function (): void {
    $haul = inTenant($this->tenant, fn () => Haul::factory()->create());

    expect(fn () => inTenant($this->tenant, fn () => $haul->delete()))->toThrow(LogicException::class);
});

it('rechaza acarreos enviados por un arco en el endpoint de la app', function (): void {
    $arch = inTenant($this->tenant, fn () => Device::factory()->arch()->active('k3')->create(['site_id' => $this->device->site_id]));

    deviceCall($arch, 'k3', 'POST', '/api/device/v1/hauls', ['hauls' => [haulInput()]])->assertForbidden();
});

it('guarda el sentido elegido en la app y rechaza uno inválido', function (): void {
    sendHauls(haulInput(['direction' => 'exit']))->assertOk()->assertJsonPath('results.0.status', 'created');

    expect(inTenant($this->tenant, fn () => Haul::query()->sole()->direction))->toBe(HaulDirection::Exit);

    sendHauls(haulInput(['direction' => 'arriba']))->assertJsonPath('results.0.status', 'invalid');
});
