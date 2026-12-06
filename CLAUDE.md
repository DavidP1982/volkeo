# CLAUDE.md · Volkeo

Volkeo es una plataforma SaaS multi-cliente para controlar acarreos de material en obras, minas, canteras y bancos de material. Este archivo es la memoria del proyecto: Claude Code lo lee en cada sesión. Mantenlo corto y actualízalo cuando una corrección deba volverse regla.

Documento de referencia: "Volkeo · Fase 0: Requerimientos y diseño" (requerimientos con códigos ACC-01, CAP-02, etc., matriz de permisos, modelo de datos y contratos de API). Cita el código del requerimiento en cada commit y PR.

## Stack

- PHP 8.4+, Laravel 13, MySQL 8.4 (Cloud SQL en producción, Google Cloud)
- Interfaz: Blade + Livewire + Tailwind CSS (últimas versiones estables) + Alpine.js
- Autenticación: Laravel Fortify (2FA TOTP). Tokens: Laravel Sanctum
- Roles y permisos: spatie/laravel-permission con "teams" = tenant
- Cobro: Laravel Cashier (Stripe). Facturación CFDI: servicio de timbrado externo
- Exportación: maatwebsite/excel, barryvdh/laravel-dompdf
- Auditoría: spatie/laravel-activitylog
- Docs de API: knuckleswtf/scribe (OpenAPI)
- Calidad: Pest, Larastan (nivel 8), Laravel Pint, GitHub Actions

## Comandos

```bash
composer install && npm install
php artisan migrate --seed          # base de desarrollo con datos de prueba
composer test                       # Pest
composer analyse                    # Larastan
composer format                     # Pint
npm run dev                         # assets en desarrollo
```

Antes de dar una tarea por terminada: `composer format && composer analyse && composer test` deben pasar.

## Estructura (monolito modular)

```
app/
  Domain/<Modulo>/        # Modelos, Actions, Policies, Events, DTOs del módulo
    Actions/              # Un caso de uso por clase: CreateHaul, GenerateSettlement...
    Models/
    Policies/
  Http/
    Controllers/Web/      # Panel
    Controllers/Api/V1/   # API externa (Sanctum)
    Controllers/Device/V1/# API de dispositivos (firma HMAC)
    Requests/             # Validación: siempre Form Requests
  Livewire/               # Componentes de pantalla
  Support/Tenancy/        # Scope y middleware de cliente
docs/                     # Arquitectura, modelo de datos, seguridad, API, despliegue, ADR
tests/Feature/<Modulo>/   # Pruebas por módulo, incluidas las de permisos y aislamiento
```

Módulos: Platform (MASTER), Tenants, Identity, Catalogs, Capture, Hauls, Settlements, Billing, ExternalApi, Notifications.

## Reglas no negociables

1. **Aislamiento por cliente.** Todo modelo operativo usa el trait `BelongsToTenant` (global scope + `tenant_id` automático). Nunca uses `withoutGlobalScopes()` fuera de `app/Domain/Platform`. Cada módulo tiene una prueba que intenta leer datos de otro cliente y espera 404.
2. **Nada de SQL armado con texto.** Solo Eloquent, Query Builder o bindings. `DB::raw` solo con valores constantes.
3. **Permisos en el servidor.** Cada acción pasa por una Policy o `Gate`. Ocultar un botón no es seguridad.
4. **Validación con Form Requests.** Nunca uses `$request->all()` para crear o actualizar modelos.
5. **Secretos solo en `.env`.** Nunca en código, pruebas, seeds ni commits.
6. **Acarreos inmutables.** Un acarreo nunca se borra ni se sobrescribe: las correcciones se registran en `haul_events`. Un acarreo dentro de un corte autorizado no se modifica.
7. **Idempotencia en captura.** `POST /hauls` acepta reenvíos con el mismo `client_uuid` y devuelve el registro existente.
8. **Cantidades como DECIMAL** y fechas en UTC; se muestran en la zona horaria del cliente.
9. **Archivos** fuera de `public/`, validados por contenido, renombrados con UUID y servidos con URL temporal.
10. **Pruebas primero para seguridad, permisos y dinero.** Cortes, cobros y permisos no se fusionan sin pruebas.

## Convenciones

- Código, tablas y campos en inglés; textos de interfaz en español de México vía `lang/es_MX`.
- PHPDoc en toda clase y método público: qué hace, por qué, parámetros y excepciones.
- `declare(strict_types=1);` en todo archivo PHP. Tipos en parámetros y retornos.
- Una Action por caso de uso, con método `handle()`. Controladores y componentes Livewire solo orquestan.
- Migraciones nunca se editan después de fusionarse: se crea una nueva.
- Ramas: `feature/<codigo-requerimiento>-descripcion`. Commits en español, en presente: "Agrega corte por transportista (COR-02)".
- Cada decisión técnica relevante se registra como ADR en `docs/adr/`.

## Diseño

Interfaz apegada a la identidad de Volkeo. Los colores y la tipografía se definen como tokens en el bloque `@theme` de `resources/css/app.css` (Tailwind 4) y el logo en `<x-logo>`; no uses colores sueltos en las vistas. Ver `docs/diseno.md`. La app del checador prioriza botones grandes, alto contraste y uso con una mano.

<!-- Pendiente: agregar paleta y tipografía de Volkeo cuando se entregue el manual de identidad. -->

## Lecciones aprendidas

<!-- Agrega aquí cada corrección que no deba repetirse. -->
