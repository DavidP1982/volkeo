<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Billing\Enums\CreditEntryType;
use App\Domain\Billing\Support\CreditLedger;
use App\Domain\Catalogs\Enums\MaterialUnit;
use App\Domain\Catalogs\Enums\SiteType;
use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Catalogs\Models\HaulRoute;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Cliente de demostración para desarrollo y el servidor de pruebas.
 *
 * Crea "Constructora Demo" con un usuario por rol principal y catálogos de
 * ejemplo. Se puede correr muchas veces: lo que ya existe no se toca.
 *
 * Las contraseñas no viven en el código (regla 5): si existe DEMO_PASSWORD
 * en el entorno se usa esa; si no, cada usuario nuevo recibe una contraseña
 * aleatoria que se imprime una sola vez en la salida del comando (en el
 * servidor de pruebas, en el registro del trabajo de migraciones).
 */
final class DemoSeeder extends Seeder
{
    public const string TENANT_NAME = 'Constructora Demo';

    /** Usuarios de demostración: correo => rol. */
    public const array USERS = [
        'admin@demo.volkeo.mx' => DefaultRole::Admin,
        'gerente@demo.volkeo.mx' => DefaultRole::OperationsManager,
        'residente@demo.volkeo.mx' => DefaultRole::Resident,
        'finanzas@demo.volkeo.mx' => DefaultRole::Finance,
        'checador@demo.volkeo.mx' => DefaultRole::Checker,
    ];

    public function run(TenantContext $context): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder no se corre en producción.');
        }

        $tenant = Tenant::query()->firstOrCreate(
            ['name' => self::TENANT_NAME],
            [
                'legal_name' => 'Constructora Demo S.A. de C.V.',
                'timezone' => 'America/Mexico_City',
                'status' => TenantStatus::Active,
            ],
        );

        // Usuario de la plantilla de Laravel con contraseña conocida ("password"):
        // no debe existir en un servidor público.
        User::query()->where('email', 'test@example.com')->delete();

        foreach (self::USERS as $email => $role) {
            $this->ensureUser($tenant, $email, $role);
        }

        // Créditos para probar la captura sin contratar (COM-03). La referencia evita sumarlos dos veces.
        app(CreditLedger::class)->apply($tenant, CreditEntryType::Adjustment, 10000, 'demo-seed', ['note' => 'Créditos de demostración']);

        $context->run($tenant, function (): void {
            if (! Site::query()->exists()) {
                $this->seedCatalogs();
            }
        });
    }

    private function ensureUser(Tenant $tenant, string $email, DefaultRole $role): void
    {
        if (User::query()->where('email', $email)->exists()) {
            return;
        }

        $fromEnv = config('app.demo_password');
        $password = is_string($fromEnv) && $fromEnv !== '' ? $fromEnv : Str::password(16, symbols: false);

        $user = new User;
        $user->forceFill([
            'tenant_id' => $tenant->id,
            'name' => $role->label().' Demo',
            'email' => $email,
            'email_verified_at' => now(),
            'password' => Hash::make($password),
        ])->save();
        $user->assignTenantRole($role);

        $shown = $fromEnv === $password ? '(la de DEMO_PASSWORD)' : $password;
        $this->command?->warn("Usuario demo {$email} · {$role->label()} · contraseña: {$shown}");
    }

    private function seedCatalogs(): void
    {
        $sites = collect([
            ['Banco La Loma', SiteType::Bank, 'Tlajomulco de Zúñiga'],
            ['Obra Periférico Sur', SiteType::Construction, 'Zapopan'],
            ['Tiro El Bajío', SiteType::Dump, 'Tlaquepaque'],
        ])->mapWithKeys(fn (array $site): array => [$site[0] => Site::query()->create([
            'name' => $site[0], 'type' => $site[1], 'city' => $site[2], 'state' => 'Jalisco', 'is_active' => true,
        ])]);

        HaulRoute::query()->create(['origin_site_id' => $sites['Banco La Loma']->id, 'destination_site_id' => $sites['Obra Periférico Sur']->id, 'distance_km' => '18.50', 'is_active' => true]);
        HaulRoute::query()->create(['origin_site_id' => $sites['Obra Periférico Sur']->id, 'destination_site_id' => $sites['Tiro El Bajío']->id, 'distance_km' => '9.20', 'is_active' => true]);

        $materials = collect(['Tepetate' => '1.600', 'Base hidráulica' => '1.950', 'Escombro' => null])
            ->map(fn (?string $density, string $name): Material => Material::query()->create([
                'name' => $name, 'unit' => MaterialUnit::CubicMeters, 'density' => $density, 'is_active' => true,
            ]));

        $carriers = collect(['Fletes Hernández', 'Transportes del Valle'])
            ->map(fn (string $name): Carrier => Carrier::query()->create(['name' => $name, 'contact_name' => 'Contacto '.$name, 'is_active' => true]));

        $drivers = collect([
            ['Juan Pérez', 0], ['Luis Ramírez', 0], ['Mario Gómez', 1],
        ])->map(fn (array $driver): Driver => Driver::query()->create([
            'name' => $driver[0], 'carrier_id' => $carriers[$driver[1]]->id, 'is_active' => true,
        ]));

        collect([
            ['C-101', 'JAL1234', '14.00', null, 'AB3102F', 0, 0],
            ['C-102', 'JAL5678', '14.00', '-0.50', 'AB3103F', 0, 1],
            ['V-201', 'JBK9012', '7.00', null, null, 1, 2],
        ])->each(fn (array $truck) => Truck::query()->create([
            'economic_number' => $truck[0], 'plate' => $truck[1], 'capacity' => $truck[2],
            'capacity_adjustment' => $truck[3], 'tag' => $truck[4],
            'carrier_id' => $carriers[$truck[5]]->id, 'driver_id' => $drivers[$truck[6]]->id,
            'material_id' => $materials['Tepetate']->id, 'is_active' => true,
        ]));
    }
}
