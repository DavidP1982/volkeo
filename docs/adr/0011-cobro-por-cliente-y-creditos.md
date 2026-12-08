# ADR 0011: El cliente paga en Stripe y los créditos se llevan en un libro de movimientos

- **Fecha:** 8 de diciembre de 2026
- **Estado:** Aceptada
- **Requerimientos:** COM-03; reglas 1, 5, 6 y 10 de CLAUDE.md. Complementa la ADR 0004.

## Contexto

COM-03 pide cobrar con tarjeta, Google Pay y Apple Pay una suscripción y paquetes de créditos. La fase 0 define el modelo: el plan incluye acarreos al mes, los créditos cubren lo que exceda, cada acarreo válido descuenta un crédito y se devuelve si se rechaza, y con saldo en cero la captura sigue en negativo hasta un límite. El plan o los créditos se activan solo cuando Stripe confirma el pago con un webhook firmado.

## Decisión

- **El "billable" de Cashier es el cliente (`Tenant`), no el usuario.** Quien paga es la empresa; los usuarios cambian. `subscriptions` lleva `tenant_id`. Estas dos tablas de Cashier no usan `BelongsToTenant`: solo se leen desde la relación `$tenant->subscriptions` y desde el webhook, que identifica al cliente por su `stripe_id`.
- **Pago alojado por Stripe (Checkout).** Volkeo nunca ve la tarjeta. Los métodos (tarjeta, Google Pay, Apple Pay, OXXO en paquetes) se encienden en el panel de Stripe, no en el código.
- **La redirección de regreso no activa nada.** Solo el webhook firmado: `customer.subscription.*` lo sincroniza Cashier, y `checkout.session.completed` o `checkout.session.async_payment_succeeded` suman créditos.
- **Webhook siempre firmado.** Las rutas de Cashier se apagan y el webhook se registra en `routes/api.php` detrás de `VerifyStripeWebhook`, que lo rechaza si falta el secreto. (Cashier lo deja pasar sin firma si no hay secreto.)
- **Una compra se valida contra el catálogo:** el cliente de Stripe debe ser el de los metadatos, el paquete debe existir, y el importe y la moneda cobrados deben ser los del paquete. Si no, se registra un aviso y no se suma nada.
- **Libro de movimientos (`credit_ledger`) más saldo en `tenants.credit_balance`.** Todo movimiento pasa por `CreditLedger::apply`, que bloquea el renglón del cliente, calcula el saldo y guarda el movimiento con el saldo resultante en una transacción. Los movimientos no se editan ni se borran.
- **Idempotencia por referencia** única por cliente y tipo: el id de la sesión de Stripe en compras, `haul:{id}:{n}` en cargos y devoluciones de un acarreo. Un webhook repetido no suma dos veces.
- **Qué cobra crédito:** el acarreo que, al registrarse, rebasa los incluidos del plan en el mes calendario del cliente (en su zona horaria; se cuentan los no rechazados). Sin plan, todos. En la prueba gratuita, ninguno. Rechazar devuelve el crédito; volver a validar un rechazado lo cobra otra vez.
- **Límite negativo:** `VOLKEO_CREDITS_OVERDRAFT` (100). Al llegar, la captura responde 402 como en la prueba vencida y el celular conserva su cola. El panel avisa desde que el saldo llega a cero.
- **Fin de la prueba:** contratar un plan o comprar créditos pasa al cliente de `trial` a `active`. No reactiva a un suspendido.
- **Cobro fallido:** `keepPastDueSubscriptionsActive`: mientras Stripe reintenta (3 intentos en 7 días) el plan sigue. Si Stripe cancela, el cliente queda con sus créditos.

## Alternativas descartadas

- **Usuario como billable.** Si el administrador deja la empresa, la suscripción se iría con él.
- **Solo un contador de saldo, sin movimientos.** No hay cómo explicar un saldo ni deshacer un error.
- **Calcular el saldo sumando movimientos en cada acarreo.** Más lento y con carreras entre capturas simultáneas; el renglón bloqueado del cliente lo resuelve.
- **Usar la cuota medida de Stripe (metered billing).** Cobraría el excedente a fin de mes, cuando la fase 0 pide prepago con créditos.

## Pendiente

- Modo de solo lectura en el panel cuando el plan se cancela por falta de pago (hoy solo se detiene la captura al agotar el límite).
- Avisos por correo de saldo bajo y de cobro fallido (NOT-01).
- El portal de Stripe (COM-04) y el CFDI por cada pago (COM-05, ADR 0012) ya están en `docs/cobro.md`.
- Pantalla de MASTER para planes, paquetes y ajustes (MAS-02); mientras tanto, comandos de artisan.
