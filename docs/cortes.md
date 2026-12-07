# Cortes (COR-02)

Un corte cierra un periodo para pagarle a un transportista o a un chofer. Decisión técnica en [ADR 0010](adr/0010-cortes.md).

## Cómo se genera

1. En **Cortes → Generar corte** se elige a quién se le paga (transportista o chofer) y el periodo (días en la zona horaria del cliente, máximo 93).
2. Entran los acarreos **validados** del periodo que no estén en otro corte.
3. A cada acarreo se le aplica su tarifa (ver [tarifas.md](tarifas.md)) y se guarda el importe. Si a alguno le falta tarifa o un dato, el corte no se genera y se indica cuál.
4. El corte queda en **borrador** con folio `C-0001`, `C-0002`…

## En borrador

- Se pueden agregar y quitar descuentos (anticipo, diésel, daño…). El neto no puede quedar negativo.
- Si faltaron acarreos (por ejemplo, seguían por validar), se **descarta** el borrador con un motivo: queda cancelado en la bitácora y sus acarreos quedan libres para generar otro.
- Los acarreos de un corte ya no se pueden validar, rechazar ni corregir.

## Permisos

| Rol | Ver | Generar, descuentos, descartar |
| --- | --- | --- |
| Administrador | Sí | Sí |
| Finanzas | Sí | Sí |
| Gerente de operaciones | Sí | No |
| Transportista, chofer | En su portal (COR-04) | No |
| Demás roles | No | No |

Un corte de otro cliente responde 404.

## Siguiente (COR-03 y COR-04)

Revisado → autorizado → pagado, con separación de funciones (quien genera no autoriza), cancelación de un corte autorizado, relación de pago en Excel y PDF, y el portal del transportista.
