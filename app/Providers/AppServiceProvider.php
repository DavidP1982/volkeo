<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Audit\Listeners\RecordSecurityEvents;
use App\Domain\Billing\Policies\BillingPolicy;
use App\Domain\Capture\Models\Device;
use App\Domain\Capture\Policies\DevicePolicy;
use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Catalogs\Models\HaulRoute;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Catalogs\Policies\CarrierPolicy;
use App\Domain\Catalogs\Policies\DriverPolicy;
use App\Domain\Catalogs\Policies\HaulRoutePolicy;
use App\Domain\Catalogs\Policies\MaterialPolicy;
use App\Domain\Catalogs\Policies\SitePolicy;
use App\Domain\Catalogs\Policies\TruckPolicy;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Policies\HaulPolicy;
use App\Domain\Identity\Authorization\PlatformRole;
use App\Domain\Identity\Policies\UserPolicy;
use App\Domain\Settlements\Models\Rate;
use App\Domain\Settlements\Models\Settlement;
use App\Domain\Settlements\Policies\RatePolicy;
use App\Domain\Settlements\Policies\SettlementPolicy;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Un contexto de cliente nuevo por petición y por trabajo en cola.
        $this->app->scoped(TenantContext::class);

        // Cobro con Stripe (COM-03): paga el cliente, no el usuario. La ruta del
        // webhook la registra routes/web.php para exigir siempre la firma.
        Cashier::ignoreRoutes();
        // Mientras Stripe reintenta un cobro fallido (3 intentos en 7 días) el plan sigue vigente.
        Cashier::keepPastDueSubscriptionsActive();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Reglas de contraseña (SEG-01): mínimo 12 caracteres y, fuera de pruebas,
        // rechazo de contraseñas que aparecen en filtraciones conocidas.
        Password::defaults(function (): Password {
            $rule = Password::min(12)->max(255);

            return $this->app->runningUnitTests() ? $rule : $rule->uncompromised();
        });

        // Bitácora de eventos de acceso y seguridad (AUD-01).
        Event::subscribe(RecordSecurityEvents::class);

        // URLs en español: /catalogos/sitios/nuevo y /catalogos/sitios/5/editar.
        Route::resourceVerbs(['create' => 'nuevo', 'edit' => 'editar']);

        // Policies de catálogos (CAT): los modelos viven en app/Domain, fuera
        // de la ruta que Laravel adivina, así que se registran a mano.
        Gate::policy(Site::class, SitePolicy::class);
        Gate::policy(HaulRoute::class, HaulRoutePolicy::class);
        Gate::policy(Material::class, MaterialPolicy::class);
        Gate::policy(Carrier::class, CarrierPolicy::class);
        Gate::policy(Driver::class, DriverPolicy::class);
        Gate::policy(Truck::class, TruckPolicy::class);
        Gate::policy(Device::class, DevicePolicy::class);
        Gate::policy(Haul::class, HaulPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Rate::class, RatePolicy::class);
        Gate::policy(Settlement::class, SettlementPolicy::class);
        Gate::policy(Tenant::class, BillingPolicy::class);

        Cashier::useCustomerModel(Tenant::class);

        // Panel de plataforma (MAS-01, MAS-02): soporte consulta, MASTER cambia.
        Gate::define('platform.view', fn (User $user): bool => $user->isPlatformUser() && $user->platform_role !== null);
        Gate::define('platform.manage', fn (User $user): bool => $user->isPlatformUser() && $user->platform_role === PlatformRole::Master);
    }
}
