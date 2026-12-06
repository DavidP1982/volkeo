<?php

declare(strict_types=1);

namespace App\Domain\Identity\Authorization;

/**
 * Permisos de Volkeo, tomados de la matriz de roles y permisos de la fase 0.
 *
 * Un permiso dice QUÉ puede hacer un rol. El ALCANCE (solo sus sitios
 * asignados, solo sus propios registros) lo aplican las Policies de cada
 * módulo. Ver DefaultRole para la asignación por rol.
 */
enum Permission: string
{
    case UsersManage = 'users.manage';
    case RolesManage = 'roles.manage';
    case SitesManage = 'sites.manage';
    case SitesView = 'sites.view';
    case TrucksManage = 'trucks.manage';
    case TrucksView = 'trucks.view';
    case CarriersManage = 'carriers.manage';
    case CarriersView = 'carriers.view';
    case MaterialsManage = 'materials.manage';
    case MaterialsView = 'materials.view';
    case DevicesManage = 'devices.manage';
    case DevicesView = 'devices.view';
    case HaulsCapture = 'hauls.capture';
    case HaulsView = 'hauls.view';
    case HaulsValidate = 'hauls.validate';
    case DashboardView = 'dashboard.view';
    case RatesManage = 'rates.manage';
    case RatesView = 'rates.view';
    case SettlementsGenerate = 'settlements.generate';
    case SettlementsAuthorize = 'settlements.authorize';
    case SettlementsMarkPaid = 'settlements.mark-paid';
    case SettlementsView = 'settlements.view';
    case ExportsRun = 'exports.run';
    case BillingManage = 'billing.manage';
    case BillingView = 'billing.view';
    case ApiTokensManage = 'api-tokens.manage';
    case AuditView = 'audit.view';

    /**
     * Nombres de todos los permisos.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $permission): string => $permission->value, self::cases());
    }
}
