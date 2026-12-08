# Registro en línea y alta guiada (COM-01)

## Flujo

1. En `/registro` (enlace "Crea tu cuenta" en el inicio de sesión) la persona escribe empresa, su nombre, correo y contraseña (SEG-01: mínimo 12 caracteres, rechazo de contraseñas filtradas) y acepta los términos.
2. `RegisterTenant` crea el cliente en **prueba gratuita** (`status = trial`, `trial_ends_at` = hoy + `VOLKEO_TRIAL_DAYS`, 14 por omisión) con sus roles precargados, y su usuario como **administrador**. Queda en la bitácora (`tenant_registered`).
3. Se le envía el correo "Confirma tu correo en Volkeo" (Fortify, enlace firmado de 60 minutos). Si el envío falla, el registro no se pierde: desde la pantalla de confirmación pide el enlace otra vez.
4. Sin correo confirmado no entra al panel (`verified`). Al confirmarlo, como es administrador, se le pide activar 2FA (ACC-02).
5. En el panel ve **Primeros pasos** (`OnboardingSteps`) hasta completarlos: sitio, materiales, camiones, tarifas, invitar a su checador y el primer acarreo.

Los usuarios invitados (ACC-05) y los de la base de demostración ya tienen el correo confirmado: la invitación llega a su correo.

## Límites

- `POST /registro`: 5 intentos por minuto por IP.
- Reenviar la confirmación: 6 por minuto (Fortify).

## Pendiente

- Límite de la prueba por acarreos (`VOLKEO_TRIAL_HAULS`, 300) y qué pasa al vencer: COM-02.
- Mientras el correo de pruebas use `onboarding@resend.dev`, Resend solo entrega al dueño de la cuenta; para registrar a otras personas hay que verificar el dominio (ver despliegue-pruebas.md).
