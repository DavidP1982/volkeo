# ADR 0010: Cortes que congelan tarifa e importe, y un acarreo en un solo corte

- **Fecha:** 7 de diciembre de 2026
- **Estado:** Aceptada
- **Requerimientos:** COR-02, COR-03; reglas 6, 8 y 10 de CLAUDE.md

## Contexto

COR-02 pide generar un corte por periodo y transportista o chofer, con viajes, volumen, importe y deducciones. Un corte es dinero: lo que se autoriza y se paga no puede cambiar porque alguien edite una tarifa después, y un acarreo no puede pagarse dos veces.

## Decisión

- El corte es para **un** transportista **o** un chofer y un periodo de días en la zona horaria del cliente (máximo 93 días).
- Solo entran acarreos **validados** que no estén en otro corte. Los pendientes no entran; la pantalla avisa cuántos quedaron fuera.
- **Todo o nada:** si a algún acarreo le falta tarifa o un dato para calcular (volumen, densidad, distancia), el corte no se genera y el mensaje dice cuáles. Así nunca se paga un corte incompleto sin darse cuenta.
- `settlement_lines` guarda por acarreo la tarifa, unidad, precio, cantidad e importe que se aplicaron. Cambiar la tarifa después no altera el corte.
- `hauls.settlement_id` liga el acarreo a su corte vigente (llave foránea). Al generar se liga con `WHERE settlement_id IS NULL` dentro de la transacción y se verifica que se ligaron todos; si otro corte tomó alguno al mismo tiempo, se aborta.
- Mientras un acarreo está en un corte no se valida, rechaza ni corrige (`HaulPolicy::review`).
- Folio consecutivo por cliente (`C-0001`).
- Los descuentos (anticipo, diésel…) solo se agregan o quitan en borrador, y el neto nunca queda negativo. Totales con enteros (`Decimal`).
- Un borrador **no se borra**: se descarta con motivo, queda como cancelado con sus líneas para la bitácora, y sus acarreos quedan libres para otro corte.
- Revisar, autorizar (con separación de funciones), marcar pagado y cancelar un corte autorizado son COR-03; la tabla ya trae esas columnas.

## Alternativas descartadas

- **Calcular el importe al vuelo con la tarifa actual.** Un cambio de tarifa movería cortes ya pagados.
- **Generar el corte saltándose los acarreos sin tarifa.** Más rápido, pero esos viajes se quedarían sin pagar sin que nadie lo note.
- **Tabla pivote acarreo–corte.** Permite historial de cortes por acarreo, pero complica garantizar "un solo corte vigente"; las líneas de cortes cancelados ya dan ese historial.
