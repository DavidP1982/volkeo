# ADR 0006: Servidor de pruebas en Cloud Run con publicación automática

- **Fecha:** 5 de diciembre de 2026
- **Estado:** Aceptada

## Contexto

Se necesita una liga fija para probar Volkeo desde el navegador y el celular mientras se desarrolla, que se actualice al fusionar cambios en `main`, con el menor costo y la menor operación posibles. La producción prevista (ADR 0005) es Cloud Run + Cloud SQL para MySQL 8.4.

Opciones consideradas:

1. **Cloud Run + Cloud SQL `db-f1-micro`** (elegida). Misma arquitectura que producción; Cloud Run cuesta casi cero porque se apaga sin tráfico; la base cuesta unos 10 USD al mes.
2. **Una máquina virtual `e2-micro` gratuita con PHP y MySQL instalados.** Gratis, pero hay que administrar el sistema operativo, parches y respaldos, y no se parece a producción.
3. **Hospedaje externo (Laravel Cloud, Forge, etc.).** Sencillo, pero fuera de Google Cloud y con otra configuración que la de producción.

## Decisión

- Imagen de contenedor (`Dockerfile`) con PHP 8.4 + Apache, sin Node ni Composer en la imagen final. La misma imagen servirá para producción.
- Configuración por variables de entorno; `APP_KEY` y la contraseña de la base en Secret Manager. La configuración se cachea al arrancar el contenedor.
- `.github/workflows/deploy-staging.yml` publica cuando la integración continua pasa en `main`: construye, sube a Artifact Registry, corre `migrate --force` como Cloud Run Job y publica una nueva revisión.
- GitHub se autentica con Workload Identity Federation (sin llaves de cuenta de servicio).
- `deploy/staging/setup-gcp.sh` crea todos los recursos de Google Cloud con un comando.
- En pruebas: colas síncronas (`QUEUE_CONNECTION=sync`), correos al registro, archivos en disco local efímero.

## Consecuencias

- Costo de alrededor de 10 a 13 USD al mes, casi todo de Cloud SQL.
- La primera visita después de un rato sin uso tarda unos segundos (arranque en frío).
- Los archivos subidos no sobreviven a una nueva versión hasta usar Cloud Storage (fase 5).
- Pendiente para cuando exista el bloqueo por IP de inicio de sesión: configurar `trustProxies` en `bootstrap/app.php` para que Laravel lea la IP real del usuario detrás del balanceador de Cloud Run. Hoy solo se corrige el esquema `https` desde Apache.
