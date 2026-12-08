<?php

declare(strict_types=1);

use App\Domain\Capture\Models\Device;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Catalogs\Support\TruckQrCode;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Support\TrialStatus;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/*
| Prueba gratuita: 14 días o 300 acarreos, lo que ocurra primero (COM-02).
*/

beforeEach(function (): void {
    Storage::fake('local');
    config(['volkeo.trial.hauls' => 3]);
    $this->travelTo('2026-12-08 12:00:00');

    $this->tenant = Tenant::factory()->create(['status' => TenantStatus::Trial, 'trial_ends_at' => now()->addDays(14)]);
    $this->finance = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Finance)->create();

    [$this->site, $this->device, $this->truck, $this->material] = inTenant($this->tenant, function (): array {
        $site = Site::factory()->create();

        return [
            $site,
            Device::factory()->active('k1')->create(['site_id' => $site->id]),
            Truck::factory()->create(),
            Material::factory()->create(),
        ];
    });
});

function trialCapture(): Illuminate\Testing\TestResponse
{
    return deviceCall(test()->device, 'k1', 'POST', '/api/device/v1/hauls', ['hauls' => [[
        'client_uuid' => (string) Str::uuid(),
        'occurred_at' => now()->subMinutes(5)->toIso8601String(),
        'qr' => app(TruckQrCode::class)->payload(test()->truck),
        'material_id' => test()->material->id,
        'fill_percentage' => 100,
        'direction' => 'exit',
    ]]]);
}

function trialHauls(int $count): void
{
    inTenant(test()->tenant, fn () => Haul::factory()->count($count)->create(['site_id' => test()->site->id]));
}

it('captura y avisa cuánto queda durante la prueba', function (): void {
    trialHauls(1);

    trialCapture()->assertOk()->assertJsonPath('results.0.status', 'created');

    $status = TrialStatus::for($this->tenant);
    expect($status->expired())->toBeFalse()
        ->and($status->daysLeft)->toBe(14)
        ->and($status->haulsLeft())->toBe(1);

    $this->actingAs($this->finance)->get('/panel')->assertSee('te quedan')->assertSee('14 días', false);
});

it('detiene la captura al llegar al tope de acarreos', function (): void {
    trialHauls(3);

    trialCapture()->assertStatus(402)->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'prueba gratuita terminó'));

    expect(inTenant($this->tenant, fn () => Haul::query()->count()))->toBe(3);

    // La configuración sigue llegando para que el celular conserve su cola.
    deviceCall($this->device, 'k1', 'GET', '/api/device/v1/config')->assertOk();

    // El panel avisa y lo ya registrado sigue visible.
    $this->actingAs($this->finance)->get('/panel')->assertSee('Tu prueba gratuita terminó');
    $this->actingAs($this->finance)->get('/acarreos')->assertOk();
});

it('detiene la captura al vencer los días de prueba', function (): void {
    $this->travelTo('2026-12-22 12:00:01');

    trialCapture()->assertStatus(402);
});

it('no limita a un cliente con plan activo', function (): void {
    $this->tenant->update(['status' => TenantStatus::Active]);
    trialHauls(5);
    $this->travelTo('2027-02-01 12:00:00');

    trialCapture()->assertOk()->assertJsonPath('results.0.status', 'created');
    $this->actingAs($this->finance)->get('/panel')->assertDontSee('Prueba gratuita');
});
