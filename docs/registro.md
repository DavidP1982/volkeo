# Registro en línea, prueba gratuita y alta guiada (COM-01, COM-02)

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

## Prueba gratuita (COM-02)

- Dura `VOLKEO_TRIAL_DAYS` días (14) o `VOLKEO_TRIAL_HAULS` acarreos (300), lo que ocurra primero (`TrialStatus`). Un cliente en prueba sin fecha de fin (anterior a COM-01) solo tiene el tope de acarreos.
- Mientras dura, todas las pantallas muestran cuánto queda.
- Al terminar, `EnsureBillingAllowsCapture` responde **402** a la captura (celular y arco). El celular conserva los acarreos en su cola y los envía cuando el cliente contrate un plan. La configuración, las fotos de acarreos ya registrados, el panel, la validación, los cortes y las exportaciones siguen funcionando.
- El tope se revisa por petición: un lote que empieza antes del tope puede pasarlo por unos acarreos.
- Contratar un plan o comprar créditos pasa al cliente a `active` y quita estos límites; desde ahí aplica el [cobro por créditos](cobro.md).

## Pendiente

- Mientras el correo de pruebas use `onboarding@resend.dev`, Resend solo entrega al dueño de la cuenta; para registrar a otras personas hay que verificar el dominio (ver despliegue-pruebas.md).
