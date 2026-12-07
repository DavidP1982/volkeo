# Cortes (COR-02, COR-03)

Un corte cierra un periodo para pagarle a un transportista o a un chofer. Decisión técnica en [ADR 0010](adr/0010-cortes.md).

## Cómo se genera

1. En **Cortes → Generar corte** se elige a quién se le paga (transportista o chofer) y el periodo (días en la zona horaria del cliente, máximo 93).
2. Entran los acarreos **validados** del periodo que no estén en otro corte.
3. A cada acarreo se le aplica su tarifa (ver [tarifas.md](tarifas.md)) y se guarda el importe. Si a alguno le falta tarifa o un dato, el corte no se genera y se indica cuál.
4. El corte queda en **borrador** con folio `C-0001`, `C-0002`…

## En borrador

- Se pueden agregar y quitar descuentos (anticipo, diésel, daño…). El neto no puede quedar negativo.
- Si faltaron acarreos (por ejemplo, seguían por validar), se **descarta** con un motivo: queda cancelado en la bitácora y sus acarreos quedan libres para generar otro.
- Los acarreos de un corte ya no se pueden validar, rechazar ni corregir.

## Flujo (COR-03)

```
borrador → revisado → autorizado → pagado
   ↓          ↓           ↓
          cancelado (libera los acarreos)
```

| Paso | Quién | Notas |
| --- | --- | --- |
| Marcar como revisado | Administrador, finanzas | Ya no admite descuentos |
| Regresar a borrador | Administrador, finanzas | Desde revisado, con motivo |
| Autorizar | Administrador | Quien generó el corte no lo autoriza. Si es el único administrador del cliente, confirma con su código de 2FA |
| Marcar como pagado | Administrador, finanzas | Referencia opcional (transferencia, cheque). Es definitivo |
| Descartar (borrador o revisado) | Administrador, finanzas | Con motivo |
| Cancelar un autorizado | Administrador | Con motivo; se genera otro corte. Un corte pagado no se cancela |

Cada paso guarda quién y cuándo, y queda en la bitácora (`settlement_reviewed`, `settlement_reopened`, `settlement_authorized`, `settlement_paid`, `settlement_discarded`, `settlement_cancelled`). Los cambios de estatus bloquean el corte (`SELECT … FOR UPDATE`) para que dos personas no lo muevan a la vez.

## Permisos

| Rol | Ver | Generar, descuentos, revisar, descartar | Autorizar, cancelar autorizado | Marcar pagado |
| --- | --- | --- | --- | --- |
| Administrador | Sí | Sí | Sí | Sí |
| Finanzas | Sí | Sí | No | Sí |
| Gerente de operaciones | Sí | No | No | No |
| Transportista, chofer | En su portal (COR-04) | No | No | No |
| Demás roles | No | No | No | No |

Un corte de otro cliente responde 404.

## Siguiente (COR-04)

Relación de pago en Excel y PDF, y el portal del transportista.
