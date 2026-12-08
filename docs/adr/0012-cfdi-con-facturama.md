# ADR 0012: CFDI de cada pago con la API Web de Facturama

- **Fecha:** 8 de diciembre de 2026
- **Estado:** Aceptada
- **Requerimientos:** COM-05; regla 5 de CLAUDE.md. Complementa las ADR 0004 y 0011.

## Contexto

Stripe no emite CFDI, y cada pago a Volkeo necesita su factura 4.0. SINTELIX ya usa Facturama.

## Decisión

- **Facturama, API Web (un solo emisor).** El emisor y sus sellos (CSD) viven en la cuenta de Facturama, así que Volkeo no guarda certificados. La autenticación es básica, con usuario y contraseña en Secret Manager. El sandbox es el valor por omisión.
- **Disparador único: `invoice.payment_succeeded` de Stripe.** Cubre el plan y las compras de créditos, que generan factura de Stripe desde COM-04. Así hay una sola fuente y una llave de idempotencia: el id de la factura de Stripe, único en `cfdi_invoices`.
- **Timbrado en un job** (`IssueCfdiJob`), para que el webhook responda pronto. `IssueCfdi` nunca lanza excepciones, porque el pago ya ocurrió. Si algo falla, el CFDI queda *por timbrar* (faltan datos o configuración) o *con error* (Facturama lo rechazó, con el motivo), y se reintenta desde la pantalla o al guardar los datos fiscales.
- **Precios con IVA incluido.** El subtotal y el IVA se calculan en centavos a partir del importe cobrado, para que el total del CFDI sea idéntico al cobro.
- **Se guarda el receptor con el que se timbró** (JSON), porque los datos del cliente pueden cambiar después.
- **El PDF y el XML no se guardan en Volkeo.** Se descargan de Facturama al pedirlos, con permiso `viewBilling` y el aislamiento por cliente. Facturama los conserva.

## Alternativas descartadas

- **Multiemisor (API Lite) o subir el CSD a Volkeo.** Solo hay un emisor, y guardar sellos agrega riesgo sin beneficio.
- **Timbrar con `checkout.session.completed`.** No cubre los cobros recurrentes del plan.
- **Factura global a público en general para quien no da datos.** Es una decisión contable. Por ahora el CFDI espera los datos y la factura global se hace en Facturama.

## Pendiente

- Leer de Stripe la forma de pago real (crédito, débito, OXXO); hoy se usa `FACTURAMA_PAYMENT_FORM`.
- Cancelación y nota de crédito al reembolsar.
- Pasar a producción: `FACTURAMA_BASE_URL=https://api.facturama.mx` con la cuenta real de SINTELIX.
