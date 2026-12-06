<?php

declare(strict_types=1);

use App\Domain\Capture\Models\Device;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Hauls\Enums\HaulDirection;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Tenants\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/*
| Arco o poste autónomo (CAP-04): campo d de LogiObra, firma ts\nd\nsha256(foto).
*/

beforeEach(function (): void {
    Storage::fake('local');
    $this->tenant = Tenant::factory()->create(['timezone' => 'America/Mexico_City']);

    [$this->arch, $this->truck] = inTenant($this->tenant, function () {
        $site = Site::factory()->create();
        $material = Material::factory()->create();
        $truck = Truck::factory()->create(['tag' => 'AB3102F', 'capacity' => '14.00', 'material_id' => $material->id]);

        return [Device::factory()->arch()->active('k-arco')->create(['site_id' => $site->id]), $truck];
    });
});

/**
 * Envía un registro como lo hace el arco: multipart con d y foto.
 */
function archCall(Device $device, string $key, string $d, ?UploadedFile $photo = null, ?int $timestamp = null): TestResponse
{
    $ts = (string) ($timestamp ?? now()->getTimestamp());
    $photoHash = $photo === null ? hash('sha256', '') : (string) hash_file('sha256', (string) $photo->getRealPath());
    $signature = hash_hmac('sha256', implode("\n", [$ts, $d, $photoHash]), $key);

    return test()->call('POST', '/api/device/v1/arco', ['d' => $d], [], $photo === null ? [] : ['foto' => $photo], [
        'HTTP_X_DEVICE_ID' => $device->uuid,
        'HTTP_X_TIMESTAMP' => $ts,
        'HTTP_X_SIGNATURE' => $signature,
        'HTTP_ACCEPT' => 'application/json',
    ]);
}

it('registra el paso con la hora del cliente convertida a UTC y la foto', function (): void {
    $this->travelTo('2026-12-06 12:00:00');
    $d = "{$this->arch->uuid},ab3102f,2026-12-06 05:03:41,ENTRADA,100";

    archCall($this->arch, 'k-arco', $d, UploadedFile::fake()->image('foto.jpg'))
        ->assertCreated()
        ->assertJsonPath('status', 'created');

    $haul = inTenant($this->tenant, fn () => Haul::query()->with('photos')->sole());

    expect($haul->truck_id)->toBe($this->truck->id)
        ->and($haul->occurred_at->utc()->format('Y-m-d H:i:s'))->toBe('2026-12-06 11:03:41')
        ->and($haul->direction)->toBe(HaulDirection::Entry)
        ->and($haul->volume)->toBe('14.00')
        ->and($haul->material_id)->toBe($this->truck->material_id)
        ->and($haul->photos)->toHaveCount(1);
});

it('responde 200 sin duplicar cuando el arco reenvía el mismo paso', function (): void {
    $this->travelTo('2026-12-06 12:00:00');
    $d = "{$this->arch->uuid},AB3102F,2026-12-06 05:03:41,SALIDA,100";

    $id = archCall($this->arch, 'k-arco', $d)->assertCreated()->json('id');
    $this->travel(2)->seconds();
    archCall($this->arch, 'k-arco', $d)->assertOk()->assertJsonPath('status', 'duplicate')->assertJsonPath('id', $id);

    expect(inTenant($this->tenant, fn () => Haul::query()->count()))->toBe(1);
});

it('guarda un tag desconocido marcado y sin camión', function (): void {
    $this->travelTo('2026-12-06 12:00:00');

    archCall($this->arch, 'k-arco', "{$this->arch->uuid},ZZ999,2026-12-06 05:10:00,ENTRADA,100")
        ->assertCreated()
        ->assertJsonPath('flags', ['unknown_tag']);

    $haul = inTenant($this->tenant, fn () => Haul::query()->sole());
    expect($haul->truck_id)->toBeNull()->and($haul->truck_tag)->toBe('ZZ999')->and($haul->volume)->toBeNull();
});

it('rechaza datos inválidos, otro id_checador y una foto alterada', function (): void {
    $this->travelTo('2026-12-06 12:00:00');

    archCall($this->arch, 'k-arco', "{$this->arch->uuid},AB3102F,2026-12-06 05:03:41,ENTRADA")->assertUnprocessable();
    archCall($this->arch, 'k-arco', 'otro-arco,AB3102F,2026-12-06 05:03:41,ENTRADA,100')->assertUnprocessable();
    archCall($this->arch, 'k-arco', "{$this->arch->uuid},AB3102F,06/12/2026 05:03,ENTRADA,100")->assertUnprocessable();
    archCall($this->arch, 'k-arco', "{$this->arch->uuid},AB3102F,2026-12-06 05:03:41,ARRIBA,100")->assertUnprocessable();

    // Firma hecha con otra foto: el servidor recalcula el hash de la que recibe.
    $ts = (string) now()->getTimestamp();
    $d = "{$this->arch->uuid},AB3102F,2026-12-06 05:03:41,ENTRADA,100";
    $signature = hash_hmac('sha256', implode("\n", [$ts, $d, hash('sha256', 'otra foto')]), 'k-arco');
    $this->call('POST', '/api/device/v1/arco', ['d' => $d], [], ['foto' => UploadedFile::fake()->image('f.jpg')], [
        'HTTP_X_DEVICE_ID' => $this->arch->uuid, 'HTTP_X_TIMESTAMP' => $ts, 'HTTP_X_SIGNATURE' => $signature, 'HTTP_ACCEPT' => 'application/json',
    ])->assertUnauthorized();

    expect(inTenant($this->tenant, fn () => Haul::query()->count()))->toBe(0);
});

it('no deja a un celular usar el endpoint del arco', function (): void {
    $phone = inTenant($this->tenant, fn () => Device::factory()->active('k-cel')->create(['site_id' => $this->arch->site_id]));

    archCall($phone, 'k-cel', "{$phone->uuid},AB3102F,2026-12-06 05:03:41,ENTRADA,100")->assertForbidden();
});
