# Cobro: plan, créditos y Stripe (COM-03)

Cómo paga un cliente por Volkeo. La decisión y sus porqués están en la [ADR 0011](adr/0011-cobro-por-cliente-y-creditos.md).

## Modelo

- **Plan mensual o anual** (Stripe Billing): incluye cierta cantidad de acarreos al mes.
- **Paquetes de créditos** (Stripe Checkout, pago único): un crédito es un acarreo fuera de lo incluido.
- Cada acarreo que rebasa el plan del mes descuenta un crédito al registrarse. Si se rechaza, se devuelve; si se vuelve a validar, se cobra otra vez.
- Sin plan, cada acarreo usa un crédito. Durante la prueba gratuita no se usan créditos.
- Con saldo en cero la captura sigue en negativo hasta `VOLKEO_CREDITS_OVERDRAFT` (100). Al llegar, la captura responde **402** y el celular guarda los acarreos hasta que se compren créditos. El panel avisa desde que el saldo llega a cero.
- El mes se cuenta en la zona horaria del cliente.

## Pantalla

`/facturacion` (menú **Facturación**):

| Rol | Ve | Contrata y compra |
| --- | --- | --- |
| Administrador (`billing.manage`) | Sí | Sí |
| Finanzas (`billing.view`) | Sí | No |
| Demás | No | No |

Muestra el plan, los acarreos del mes, el saldo, los planes y paquetes disponibles y los últimos 30 movimientos.

## Cómo se paga

1. El administrador elige plan o paquete. Volkeo abre la página de pago de Stripe; la tarjeta nunca pasa por Volkeo.
2. Stripe avisa por **webhook firmado** a `POST /api/stripe/webhook`.
3. Con el aviso, Volkeo activa el plan o suma los créditos. Regresar de la página de pago no activa nada por sí solo.

El webhook debe recibir estos eventos:

- `customer.subscription.created`, `customer.subscription.updated`, `customer.subscription.deleted`
- `customer.updated`, `customer.deleted`
- `invoice.payment_action_required`, `invoice.payment_succeeded`
- `checkout.session.completed`, `checkout.session.async_payment_succeeded`

Sin `STRIPE_WEBHOOK_SECRET` el webhook rechaza todo.

## Portal de facturación (COM-04)

En `/facturacion`, el botón **Tarjeta, pagos y facturas** abre el portal de Stripe. Solo lo ve el administrador (`billing.manage`) y aparece después del primer pago, cuando el cliente ya existe en Stripe. Ahí el cliente:

- cambia su tarjeta,
- ve sus pagos y descarga facturas y recibos de Stripe,
- cancela su plan (el cambio regresa a Volkeo por el webhook).

Las compras de créditos generan factura de Stripe (`invoice_creation`) para que aparezcan en el portal. Stripe cobra una comisión adicional por esas facturas (Stripe Invoicing); si no se quiere, se quita esa opción en `StartCheckout`. Estas facturas de Stripe **no son CFDI**: el CFDI es COM-05.

Qué permite el portal se configura una vez en Stripe: *Settings → Billing → Customer portal*. Activa "Payment methods", "Invoice history" y, si se quiere, "Cancel subscriptions". Hazlo en modo de prueba y en modo real.

## Factura CFDI de cada pago (COM-05)

Cada pago confirmado por Stripe (`invoice.payment_succeeded`, del plan o de créditos) crea un CFDI 4.0 en `cfdi_invoices` y se timbra en **Facturama** (API Web: el emisor es la cuenta de Facturama de SINTELIX). La decisión está en la [ADR 0012](adr/0012-cfdi-con-facturama.md).

- **Comprobante:** ingreso (I), PUE, moneda MXN, un concepto con clave SAT `81112101` y unidad `E48`. El IVA del 16% se desglosa del importe cobrado, porque los precios incluyen IVA. Serie `FACTURAMA_SERIE` y folio igual al id interno.
- **Forma de pago:** `FACTURAMA_PAYMENT_FORM` (04, tarjeta de crédito). Un pago con débito (28) u OXXO (01) sale con 04. Mientras no se lea el medio real desde Stripe, el contador lo corrige con una sustitución.
- **Receptor:** los datos fiscales que captura el administrador en Facturación: razón social sin régimen societario, RFC, régimen fiscal, código postal y uso del CFDI. Deben coincidir con la constancia de situación fiscal o el SAT rechaza la factura.
- **Sin datos fiscales** o sin Facturama configurado, el CFDI queda **por timbrar**. Se timbra solo en cuanto se guardan los datos.
- **Rechazo de Facturama:** el CFDI queda **con error** y muestra el motivo (por ejemplo, un código postal que no corresponde al RFC). El administrador corrige sus datos y pulsa **Reintentar**.
- **Envío:** si hay correo de facturación, Facturama envía el PDF y el XML. Finanzas y el administrador también los descargan en Facturación.
- **Un pago, un CFDI:** el id de la factura de Stripe es único; un aviso repetido no timbra dos veces.
- **No incluido:** cancelación y notas de crédito por reembolsos, y factura global a público en general. Por ahora se hacen en Facturama.

### Variables de Facturama

| Variable | Dónde | Para qué |
| --- | --- | --- |
| `FACTURAMA_BASE_URL` | `.env` | `https://apisandbox.facturama.mx` (pruebas) o `https://api.facturama.mx` (producción) |
| `FACTURAMA_USER`, `FACTURAMA_PASSWORD` | Secret Manager | Acceso a la API |
| `FACTURAMA_EXPEDITION_PLACE` | `.env` | Código postal del domicilio fiscal del emisor |
| `FACTURAMA_SERIE`, `FACTURAMA_PAYMENT_FORM` | `.env` | Serie (VK) y forma de pago (04) |

En el servidor de pruebas:

1. En Cloud Shell, corre `bash deploy/staging/enable-facturama.sh` y pega el usuario y la contraseña de tu cuenta del **sandbox** de Facturama.
2. Después, en GitHub, crea la variable `FACTURAMA_EXPEDITION_PLACE` con el código postal del emisor y vuelve a publicar. Si la variable existe y los secretos no, la publicación falla.

## Variables

| Variable | Dónde | Para qué |
| --- | --- | --- |
| `STRIPE_SECRET` | Secret Manager | Llave secreta de Stripe |
| `STRIPE_WEBHOOK_SECRET` | Secret Manager | Firma del webhook (`whsec_...`) |
| `STRIPE_KEY` | `.env` | Llave publicable (no se usa con Checkout alojado) |
| `CASHIER_CURRENCY` | `.env` | `mxn` |
| `VOLKEO_CREDITS_OVERDRAFT` | `.env` | Límite negativo de créditos (100) |

Las llaves nunca van en el código, en las pruebas ni en el chat.

## Catálogo y ajustes (mientras llega MAS-02)

El precio se crea primero en Stripe y se liga aquí por su id. El importe debe ser igual al de Stripe, porque con él se revisa cada pago de créditos.

```bash
php artisan volkeo:catalogo-cobro plan price_XXXX "Básico" 1499.00 1000            # 1,000 acarreos al mes
php artisan volkeo:catalogo-cobro plan price_YYYY "Básico anual" 14990.00 1000 --periodo=year
php artisan volkeo:catalogo-cobro paquete price_ZZZZ "1,000 créditos" 500.00 1000
php artisan volkeo:ajustar-creditos 5 2000 --motivo="Tarifa especial pagada por SPEI"
```

Los ajustes quedan en los movimientos y en la bitácora.

## Servidor de pruebas

Solo con llaves de **modo de prueba** de Stripe.

1. En Stripe (modo de prueba), crea un endpoint de webhook a `https://<servidor-de-pruebas>/api/stripe/webhook` con los eventos de arriba y copia su secreto `whsec_...`.
2. En Cloud Shell, corre `bash deploy/staging/enable-stripe.sh` y pega la llave secreta `sk_test_...` y el `whsec_...`. No se ven en pantalla.
3. En GitHub, en *Settings → Secrets and variables → Actions → Variables*, crea `STRIPE_ENABLED` con valor `true` y vuelve a publicar.
4. Crea los precios en Stripe y dalos de alta con `volkeo:catalogo-cobro`.
5. Paga con la tarjeta de prueba `4242 4242 4242 4242`.

El cliente demo trae 10,000 créditos de demostración para probar la captura sin contratar.
