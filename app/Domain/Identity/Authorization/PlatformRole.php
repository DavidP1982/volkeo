<?php

declare(strict_types=1);

namespace App\Domain\Identity\Authorization;

/**
 * Rol de un usuario del equipo de Volkeo (nivel 1 de acceso).
 *
 * Los usuarios de plataforma no pertenecen a ningún cliente, por eso su rol
 * no vive en spatie/laravel-permission (cuyos roles son por cliente).
 */
enum PlatformRole: string
{
    /** Administra clientes, planes, créditos y la plataforma completa. */
    case Master = 'master';

    /** Consulta clientes y entra temporalmente a uno con su autorización. */
    case Support = 'support';
}
