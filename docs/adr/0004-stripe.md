# ADR 0004: Stripe para cobros, PayPal después

- **Fecha:** 5 de diciembre de 2026
- **Estado:** Aceptada

## Contexto

Volkeo debe cobrar en línea con tarjeta de crédito y débito, Google Pay, Apple Pay y PayPal, en México.

## Decisión

Empezar con Stripe mediante Laravel Cashier: Stripe Billing para la suscripción y Stripe Checkout para paquetes de créditos de pago único. PayPal se integra en una etapa posterior.

## Consecuencias

- Un solo proveedor cubre tarjeta, Google Pay, Apple Pay y OXXO en México.
- Los datos de tarjeta nunca tocan el servidor de Volkeo (Checkout alojado por Stripe), lo que reduce el alcance de PCI.
- Comisiones en México: 3.6% + $3 MXN por cobro con tarjeta, más 0.7% en suscripciones de Stripe Billing, más IVA ([precios](https://stripe.com/en-mx/pricing)).
- Stripe no emite CFDI: se integra un servicio de timbrado aparte.
