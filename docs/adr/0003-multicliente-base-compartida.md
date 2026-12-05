# ADR 0003: Varios clientes en una base de datos compartida

- **Fecha:** 5 de diciembre de 2026
- **Estado:** Aceptada

## Contexto

Volkeo atenderá a muchos clientes con volúmenes desde unos cientos hasta millones de acarreos. Las opciones son una base por cliente o una base compartida con columna de cliente.

## Decisión

Base compartida. Cada tabla operativa lleva `tenant_id`; el trait `BelongsToTenant` agrega un filtro global y llena el campo al crear. Los roles usan la función "teams" de spatie/laravel-permission con el cliente como equipo.

## Consecuencias

- Alta de clientes instantánea y migraciones de base de datos una sola vez para todos.
- Un error en el filtro expondría datos de otro cliente. Por eso cada módulo tiene pruebas de aislamiento obligatorias, y `withoutGlobalScopes()` solo se permite en el módulo Platform.
- Todos los índices compuestos empiezan por `tenant_id`.
- Si un cliente grande lo exige, se le puede dar una base propia más adelante.
