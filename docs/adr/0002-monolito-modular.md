# ADR 0002: Monolito modular

- **Fecha:** 5 de diciembre de 2026
- **Estado:** Aceptada

## Contexto

Volkeo tiene varias áreas (captura, acarreos, cortes, cobro, API) pero un equipo pequeño. Varios servicios separados multiplicarían el trabajo de despliegue, monitoreo y depuración.

## Decisión

Una sola aplicación Laravel organizada en módulos bajo `app/Domain/<Modulo>`, con Actions, Policies y eventos por módulo. Ver [arquitectura.md](../arquitectura.md).

## Consecuencias

- Un solo despliegue y una sola base de datos.
- Las fronteras entre módulos se respetan por convención y se vigilan con pruebas de arquitectura (Pest `arch`).
- Si un módulo crece mucho (por ejemplo, la API de dispositivos), se puede separar después sin reescribir el resto.
