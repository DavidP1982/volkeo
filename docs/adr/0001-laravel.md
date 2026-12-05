# ADR 0001: Laravel como framework

- **Fecha:** 5 de diciembre de 2026
- **Estado:** Aceptada

## Contexto

Volkeo se escribe en PHP, como LogiObra. LogiObra, escrito sin framework, acumuló inyección SQL, contraseñas en texto plano, sesiones mal validadas y una API sin autenticación. Volkeo necesita varios clientes aislados, cobro en línea, APIs con token y documentación para crecer.

## Decisión

Usar Laravel (versión 13, PHP 8.4+). La base de datos se decide en el [ADR 0005](0005-google-cloud-mysql.md).

## Consecuencias

- El ORM, la validación, CSRF, el hash de contraseñas, las sesiones seguras y los tokens vienen resueltos y probados por la comunidad.
- Las convenciones de Laravel hacen el código predecible para otros desarrolladores y para Claude Code.
- Paquetes maduros para lo que pide Volkeo: Fortify, Sanctum, Cashier, spatie/laravel-permission, Laravel Excel.
- Se depende del ciclo de versiones de Laravel: una versión mayor al año, que hay que actualizar.
