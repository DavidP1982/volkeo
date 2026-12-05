# Arquitectura

Volkeo es un **monolito modular** en Laravel: una sola aplicación y una sola base de datos, organizada en módulos con fronteras claras. Es más simple de desplegar y depurar que varios servicios, y los módulos permiten separar una parte en el futuro si alguna vez hace falta.

## Módulos

| Módulo | Carpeta | Responsabilidad |
| --- | --- | --- |
| Platform | `app/Domain/Platform` | Panel MASTER: clientes, planes, salud de la plataforma |
| Tenants | `app/Domain/Tenants` | Alta de clientes, configuración, aislamiento |
| Identity | `app/Domain/Identity` | Usuarios, inicio de sesión, 2FA, roles, permisos, invitaciones |
| Catalogs | `app/Domain/Catalogs` | Sitios, geocercas, camiones, materiales, transportistas, choferes, rutas |
| Capture | `app/Domain/Capture` | Dispositivos (app y poste), vinculación, API de dispositivos |
| Hauls | `app/Domain/Hauls` | Acarreos, fotos, validación, historial |
| Settlements | `app/Domain/Settlements` | Tarifas y cortes de pago |
| Billing | `app/Domain/Billing` | Suscripciones, créditos, Stripe, facturación CFDI |
| ExternalApi | `app/Domain/ExternalApi` | Tokens y API para sistemas de los clientes |
| Notifications | `app/Domain/Notifications` | Avisos en la plataforma y por correo |

Un módulo puede usar los modelos de otro, pero solo cambia datos de otro módulo a través de sus Actions o de eventos.

## Capas dentro de un módulo

```
Petición HTTP / componente Livewire / comando
        │
        ▼
Form Request (valida)  →  Policy (autoriza)
        │
        ▼
Action (un caso de uso: CreateHaul, GenerateSettlement…)
        │
        ▼
Modelos Eloquent (con filtro automático por cliente)  →  MySQL 8.4
        │
        └─→ Eventos  →  Listeners (notificaciones, créditos, auditoría)
```

- **Controladores y componentes Livewire** solo orquestan: reciben la petición, llaman a la Action y devuelven la respuesta.
- **Actions** contienen la lógica de negocio. Se prueban directamente.
- **Policies** deciden quién puede hacer qué, según la matriz de permisos de la fase 0.

## Aislamiento por cliente

Todos los clientes comparten la base de datos. Cada tabla operativa tiene `tenant_id`, y el trait `BelongsToTenant` agrega un filtro global a toda consulta y llena `tenant_id` al crear. El cliente activo se fija al iniciar la petición: por la sesión en el panel, por el token en la API externa y por el dispositivo en la API de dispositivos. Ver [ADR 0003](adr/0003-multicliente-base-compartida.md).

## Tres puertas de entrada

| Entrada | Ruta | Autenticación |
| --- | --- | --- |
| Panel web | `/` | Sesión + 2FA |
| API de dispositivos | `/api/device/v1` | Llave por dispositivo + firma HMAC |
| API externa | `/api/v1` | Token Sanctum con permisos |
