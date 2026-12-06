<?php

declare(strict_types=1);

namespace App\Domain\Identity\Authorization;

use App\Domain\Identity\Authorization\Permission as P;

/**
 * Roles que Volkeo crea para cada cliente nuevo (ROL-01).
 *
 * Reflejan la matriz de roles y permisos de la fase 0. El administrador
 * cliente puede crear roles propios después (ROL-02); estos son el punto
 * de partida. Si cambia la matriz, cambia aquí y en sus pruebas.
 *
 * Alcance que aplican las Policies (no los permisos):
 * - Residente, Checador y Consulta: solo sus sitios asignados.
 * - Transportista: solo sus camiones, choferes, acarreos y cortes.
 * - Chofer: solo sus propios viajes y cortes.
 * - Checador: en acarreos, solo los que capturó en el día.
 */
enum DefaultRole: string
{
    case Admin = 'admin';
    case OperationsManager = 'operations-manager';
    case Resident = 'resident';
    case Finance = 'finance';
    case Checker = 'checker';
    case Carrier = 'carrier';
    case Driver = 'driver';
    case Viewer = 'viewer';

    /**
     * Nombre que ve el usuario.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::OperationsManager => 'Gerente de operaciones',
            self::Resident => 'Residente de obra',
            self::Finance => 'Finanzas',
            self::Checker => 'Checador',
            self::Carrier => 'Transportista',
            self::Driver => 'Chofer',
            self::Viewer => 'Consulta',
        };
    }

    /**
     * Indica si el rol exige verificación en dos pasos (ACC-02).
     */
    public function requiresTwoFactor(): bool
    {
        return $this === self::Admin;
    }

    /**
     * Permisos del rol según la matriz de la fase 0.
     *
     * @return list<P>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => P::cases(),
            self::OperationsManager => [
                P::SitesManage, P::SitesView, P::TrucksManage, P::TrucksView,
                P::CarriersManage, P::CarriersView, P::MaterialsManage, P::MaterialsView,
                P::DevicesManage, P::DevicesView, P::HaulsCapture, P::HaulsView, P::HaulsValidate,
                P::DashboardView, P::RatesView, P::SettlementsView, P::ExportsRun,
            ],
            self::Resident => [
                P::SitesView, P::TrucksView, P::CarriersView, P::MaterialsView, P::DevicesView,
                P::HaulsCapture, P::HaulsView, P::HaulsValidate, P::DashboardView, P::ExportsRun,
            ],
            self::Finance => [
                P::SitesView, P::TrucksView, P::CarriersView, P::MaterialsView, P::HaulsView,
                P::DashboardView, P::RatesManage, P::RatesView, P::SettlementsGenerate,
                P::SettlementsMarkPaid, P::SettlementsView, P::ExportsRun, P::BillingView,
            ],
            self::Checker => [
                P::TrucksView, P::MaterialsView, P::HaulsCapture, P::HaulsView,
            ],
            self::Carrier => [
                P::TrucksView, P::CarriersView, P::HaulsView, P::DashboardView,
                P::RatesView, P::SettlementsView, P::ExportsRun,
            ],
            self::Driver => [
                P::TrucksView, P::HaulsView, P::SettlementsView,
            ],
            self::Viewer => [
                P::SitesView, P::HaulsView, P::DashboardView, P::ExportsRun,
            ],
        };
    }
}
