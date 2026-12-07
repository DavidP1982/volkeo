# Servidor de pruebas (staging)

El servidor de pruebas es una copia de Volkeo en Google Cloud con una liga fija, para probar la plataforma desde el navegador o el celular. Se actualiza solo: cada vez que se fusiona un cambio a `main` y las pruebas automáticas pasan, GitHub construye la aplicación y la publica en unos 5 minutos.

Decisión y alternativas: [ADR 0006](adr/0006-servidor-de-pruebas.md).

## Cómo está armado

| Pieza | Servicio | Nombre |
| --- | --- | --- |
| Aplicación (web y APIs) | Cloud Run, se apaga sola cuando nadie la usa | `volkeo-staging` |
| Migraciones de la base | Cloud Run Job, corre en cada publicación | `volkeo-staging-migrate` |
| Base de datos | Cloud SQL para MySQL 8.4, instancia más chica | `volkeo-staging` |
| Imágenes de la aplicación | Artifact Registry (guarda las 5 más recientes) | `volkeo` |
| `APP_KEY` y contraseña de la base | Secret Manager | `volkeo-staging-app-key`, `volkeo-staging-db-password` |
| Publicación desde GitHub | GitHub Actions + Workload Identity Federation (sin llaves) | `.github/workflows/deploy-staging.yml` |

Región: `us-central1` (Iowa), la más barata. Los correos (invitaciones, recuperar contraseña) no se envían: quedan en el registro de Cloud Run. Las fotos y archivos subidos se pierden al publicar una nueva versión; se pasarán a Cloud Storage cuando exista esa función.

## Costo aproximado

| Concepto | Al mes |
| --- | --- |
| Cloud SQL `db-f1-micro` con 10 GB y respaldos | 10 a 12 USD |
| Cloud Run | 0 USD dentro de la capa gratuita para uso de pruebas |
| Artifact Registry y Secret Manager | Menos de 1 USD |
| **Total** | **Alrededor de 10 a 13 USD** |

Las cuentas nuevas de Google Cloud reciben 300 USD de crédito por 90 días. Para no pagar la base cuando no se usa, se puede detener en la consola (SQL > volkeo-staging > Detener) y volver a iniciar después.

## Puesta en marcha (una sola vez)

### 1. Cuenta y facturación

1. Entra a [console.cloud.google.com](https://console.cloud.google.com) con la cuenta de Google de la empresa.
2. Acepta los términos y activa la prueba gratuita o la facturación (pide una tarjeta; no cobra mientras dure el crédito).
3. Recomendado: en **Facturación > Presupuestos y alertas** crea un presupuesto de 20 USD al mes con aviso por correo.

### 2. Proyecto

1. Arriba a la izquierda, en el selector de proyectos, elige **Proyecto nuevo**.
2. Nombre: `volkeo-pruebas`. Google le asigna un ID (por ejemplo `volkeo-pruebas-123456`); anótalo.
3. Verifica que el proyecto tenga la cuenta de facturación ligada (**Facturación > Administrar cuentas de facturación > Mis proyectos**).

### 3. Preparar todo con un comando

1. Con el proyecto `volkeo-pruebas` seleccionado, abre **Cloud Shell**: el botón `>_` arriba a la derecha. Se abre una terminal abajo.
2. Copia y pega esto, cambiando `ID_DEL_PROYECTO`, y presiona Enter:

```bash
curl -fsSLO https://raw.githubusercontent.com/DavidP1982/volkeo/main/deploy/staging/setup-gcp.sh
bash setup-gcp.sh ID_DEL_PROYECTO
```

3. Si pregunta "Authorize Cloud Shell", elige **Authorize**. Tarda unos 10 minutos; la base de datos es lo más lento.
4. Al final imprime tres valores: `GCP_PROJECT_ID`, `GCP_WIF_PROVIDER` y `GCP_DEPLOY_SA`. No son secretos.

### 4. Darle esos valores a GitHub

Los valores del proyecto `volkeo-pruebas` ya están escritos en `.github/workflows/deploy-staging.yml`. Si algún día se usa otro proyecto, en GitHub ve a **Settings > Secrets and variables > Actions > Variables** y crea `GCP_PROJECT_ID`, `GCP_WIF_PROVIDER` y `GCP_DEPLOY_SA` con los valores nuevos: tienen prioridad sobre los escritos en el archivo.

### 5. Primera publicación

En GitHub: **Actions > Servidor de pruebas > Run workflow**, marca **Borrar la base de pruebas y llenarla con datos de ejemplo** y presiona **Run workflow**. Cuando termine (palomita verde), la liga aparece en el resumen de la ejecución y tiene esta forma:

`https://volkeo-staging-NUMERO_DEL_PROYECTO.us-central1.run.app`

A partir de ahí, cada fusión a `main` la actualiza sola.

### 6. Abrir la liga al público (si marca "Forbidden")

Las organizaciones de Google Workspace bloquean por omisión que un servicio sea público. Para el servidor de pruebas: Consola > **Cloud Run** > `volkeo-staging` > pestaña **Seguridad** > en Autenticación elige **Permitir acceso público** > **Guardar**. Se hace una sola vez; las publicaciones siguientes conservan el ajuste. El inicio de sesión de Volkeo sigue protegiendo los datos.

## Correo (invitaciones, recuperación de contraseña, avisos de bloqueo)

Sin configurar, el servidor de pruebas **no envía correos**: solo los escribe en el registro (`MAIL_MAILER=log`). Para enviarlos se usa [Resend](https://resend.com) por SMTP (`smtp.resend.com`, puerto 587, usuario `resend`, la contraseña es la llave).

1. Crea una cuenta en resend.com.
2. **API Keys > Create API Key**, permiso **Sending access**. Copia la llave (empieza con `re_`); solo se muestra una vez.
3. En Google Cloud, con el proyecto de pruebas, abre **Cloud Shell** y pega:

```bash
curl -fsSLO https://raw.githubusercontent.com/DavidP1982/volkeo/main/deploy/staging/enable-mail.sh
bash enable-mail.sh ID_DEL_PROYECTO
```

   Pega la llave cuando la pida (no se ve en pantalla). Queda en Secret Manager como `volkeo-staging-mail-password`.
4. En GitHub: **Settings > Secrets and variables > Actions > Variables > New repository variable**. Nombre `MAIL_FROM_ADDRESS`, valor el remitente:
   - Sin dominio propio: `onboarding@resend.dev`. Resend **solo entrega al correo con el que abriste la cuenta**; sirve para probar.
   - Con dominio verificado en Resend (**Domains > Add domain** y los registros DNS que indica): por ejemplo `no-responder@tudominio.com`. Así llega a cualquier persona.
5. **Actions > Servidor de pruebas > Run workflow** sin marcar la casilla. El resumen de la ejecución dice "Correo: Resend".

Para apagar el envío, borra la variable `MAIL_FROM_ADDRESS` y vuelve a publicar.

## Operación

| Quiero... | Cómo |
| --- | --- |
| Ver si la última publicación funcionó | GitHub > Actions > Servidor de pruebas |
| Volver a publicar sin cambios | Actions > Servidor de pruebas > Run workflow |
| Empezar con datos de prueba limpios | Run workflow con la casilla marcada. **Borra todo lo capturado en pruebas.** |
| Ver errores de la aplicación | Consola > Cloud Run > volkeo-staging > Registros |
| Ver un correo que "se envió" | Igual que errores: el correo completo aparece en el registro |
| Regresar a una versión anterior | Consola > Cloud Run > volkeo-staging > Revisiones > Administrar tráfico |
| Ahorrar mientras no se usa | Consola > SQL > volkeo-staging > Detener |

## Seguridad

- Ninguna contraseña ni llave está en el repositorio ni en GitHub. `APP_KEY` y la contraseña de la base se generan en Google Cloud y viven en Secret Manager.
- GitHub se autentica con Google por Workload Identity Federation, limitado a este repositorio por su id numérico. No existe una llave de cuenta de servicio que se pueda filtrar.
- La cuenta de publicación solo puede publicar en Cloud Run, subir imágenes y usar la cuenta de la aplicación. La cuenta de la aplicación solo puede conectarse a Cloud SQL y leer sus secretos (`APP_KEY`, contraseña de la base y, si se activa el correo, la llave de Resend).
- `APP_DEBUG=false`: los errores no muestran detalles en pantalla; se consultan en el registro.
- El servidor de pruebas es público en internet. No cargues datos reales de clientes.
