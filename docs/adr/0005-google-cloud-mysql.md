# ADR 0005: Google Cloud con MySQL en Cloud SQL

- **Fecha:** 5 de diciembre de 2026
- **Estado:** Aceptada

## Contexto

Volkeo se hospedará en Google Cloud. El diseño original usaba MariaDB, pero Cloud SQL, la base de datos administrada de Google, ofrece MySQL, PostgreSQL y SQL Server, no MariaDB. La alternativa era instalar MariaDB en una máquina virtual y administrar nosotros respaldos, parches y recuperación.

## Decisión

Usar **MySQL 8.4 en Cloud SQL**. Desarrollo local y GitHub Actions usan la misma versión.

Arquitectura de hospedaje prevista (se detalla en la fase 5):

| Pieza | Servicio de Google Cloud |
| --- | --- |
| Aplicación web y APIs | Cloud Run (contenedor) |
| Base de datos | Cloud SQL para MySQL 8.4 |
| Fotos de acarreos | Cloud Storage, privado, con URL firmadas temporales |
| Tareas en segundo plano | Cloud Run Jobs o un worker de colas |
| Secretos (llaves de Stripe, APP_KEY) | Secret Manager |

## Consecuencias

- Google administra respaldos automáticos, recuperación a un punto en el tiempo, parches y alta disponibilidad.
- Laravel funciona igual con MySQL; no se usa ninguna función exclusiva de MariaDB. Las geocercas usan tipos espaciales de MySQL.
- La migración desde LogiObra (MariaDB) se hace con el comando de importación, no copiando la base, así que el cambio de motor no la afecta.
- Costo de Cloud SQL desde aproximadamente 10 USD al mes en la instancia más chica para el piloto; crece con el uso.
