# Accesos, roles y permisos

## Tres niveles

| Nivel | Quién | Dónde vive su rol |
| --- | --- | --- |
| Plataforma | Equipo de Volkeo: `master` y `support` | Columna `users.platform_role`; `users.tenant_id` es nulo |
| Administrador cliente | Dueño o gerente del cliente | Rol `admin` del cliente (spatie/laravel-permission) |
| Usuario de plataforma | Residente, finanzas, checador, transportista, chofer, consulta | Roles del cliente (spatie/laravel-permission) |

## Roles y permisos por cliente

- Los roles de spatie/laravel-permission usan "teams", y el team es el cliente (`roles.tenant_id`). `TenantTeamResolver` toma el cliente de `TenantContext`, así que un rol de un cliente nunca aplica en otro.
- Al crear un cliente se crean sus 8 roles precargados (`CreateDefaultRoles`). La asignación de permisos está en `App\Domain\Identity\Authorization\DefaultRole` y refleja la matriz de la fase 0. Si cambia la matriz, cambia ahí y en `tests/Feature/Identity/RolesTest.php`.
- Un permiso dice **qué** puede hacer un rol. El **alcance** (solo sus sitios, solo sus registros) lo aplican las Policies de cada módulo.
- Para asignar un rol: `$user->assignTenantRole(DefaultRole::Resident)`. Para consultarlo: `$user->hasTenantRole(...)`.

## Inicio de sesión y 2FA

- Laravel Fortify atiende inicio de sesión, recuperación de contraseña y 2FA. Las vistas están en `resources/views/auth`.
- El registro abierto está apagado: los usuarios entran por invitación.
- 2FA es obligatorio para usuarios de plataforma y administradores de cliente (`User::requiresTwoFactor()`). El middleware `EnsureTwoFactorIsEnabled` los manda a `/cuenta/seguridad` hasta que lo activen.
- Tras 5 intentos fallidos (correo + IP) el acceso se bloquea un minuto y el usuario recibe un correo (`NotifyUserOfLockout`).
- Al pedir recuperar contraseña, la respuesta es la misma exista o no el correo.

## Invitaciones

`InviteUser` crea una invitación con rol (y sitios) y envía el enlace por correo. El enlace vence en 72 horas y se usa una vez. En la base solo se guarda el hash SHA-256 del token. `AcceptInvitation` crea el usuario en el cliente con su rol y sus sitios.

## Pantalla de usuarios (ACC-05, ROL-03)

- `/usuarios`, solo con `users.manage` (administrador del cliente, `UserPolicy`). Lista usuarios e invitaciones pendientes; invita, reenvía (enlace nuevo, el anterior deja de servir), cancela y cambia roles y sitios.
- Los usuarios no usan `BelongsToTenant`, así que `UserController` los busca siempre con el `tenant_id` del cliente activo: un id de otro cliente da 404.
- `UpdateUserAccess` cambia roles y sitios. Nadie se quita a sí mismo el rol de administrador y el cliente siempre conserva al menos uno. Cada cambio queda en la bitácora (`user_access_updated`) con los roles y sitios antes y después.

## Sitios asignados (ROL-03)

- Tabla `site_user` (con `tenant_id`). Los sitios se validan contra el cliente activo al invitar y al editar.
- Residente y consulta solo ven acarreos (lista, detalle, revisión y exportaciones) de sus sitios (`HaulVisibility`). **Sin sitios asignados no ven ninguno**: el alcance falla cerrado. La pantalla de usuarios lo marca como "Ninguno: no ve acarreos".
- Administrador, gerente de operaciones y finanzas ven todos los sitios sin asignación. Transportista, chofer y checador siguen con su alcance propio (sus camiones, sus acarreos, lo capturado hoy).

## Contraseñas y sesiones

- Argon2id (`config/hashing.php`).
- Mínimo 12 caracteres; fuera de pruebas se rechazan contraseñas filtradas (Have I Been Pwned, consulta anónima por prefijo de hash).
- Sesión cifrada, 30 minutos de inactividad; `SESSION_SECURE_COOKIE=true` en producción.

## Bitácora de auditoría (AUD-01)

Cada evento de seguridad queda en `activity_log` con cliente, usuario, IP y fecha en UTC:
inicio y cierre de sesión, intentos fallidos, bloqueos, recuperación de contraseña,
cambios en la verificación en dos pasos, invitaciones y asignación de roles.

- Las entradas son inmutables: el modelo `AuditEntry` lanza una excepción al modificarlas o borrarlas.
- Se conservan 730 días (`activitylog:clean`).
- El administrador del cliente las consulta en `/panel/bitacora` (permiso `audit.view`); solo ve las de su cliente.
- Para registrar un evento nuevo usa `App\Support\Audit\AuditLogger::record()`. Nunca guardes contraseñas, tokens ni códigos en `properties`.
