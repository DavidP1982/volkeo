<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Audit\Listeners\RecordSecurityEvents;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Un contexto de cliente nuevo por petición y por trabajo en cola.
        $this->app->scoped(TenantContext::class);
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
    }
}
