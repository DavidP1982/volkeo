# Tarifas (COR-01)

Viven en `app/Domain/Settlements`. Pantalla en `/tarifas`. Decisión en `docs/adr/0009-tarifas.md`.

| Quién | Puede |
| --- | --- |
| Administrador, finanzas (`rates.manage`) | Ver, crear y editar |
| Gerente de operaciones (`rates.view` y ve todos los acarreos) | Ver |
| Transportista | Nada aquí; verá sus tarifas en su portal |
| Resto | Nada |

## Cómo se elige la tarifa de un acarreo

1. Tarifas activas del cliente, vigentes el día del acarreo en la zona horaria del cliente.
2. Cada dimensión vacía coincide con todo; llena, solo con el mismo valor del acarreo.
3. Gana la más específica: ruta > transportista > material > sitio. Empate: vigencia más reciente.

## Importe

| Forma de cobro | Cantidad |
| --- | --- |
| Por viaje | 1 |
| Por m³ | Volumen del acarreo |
| Por tonelada | Volumen × densidad del material (sin densidad: no se calcula) |
| Por km | Distancia de la ruta del acarreo (sin ruta o sin distancia: no se calcula) |

Importe = precio × cantidad, exacto al centavo (`Decimal`, `RateResolver`). En el detalle del acarreo se muestra la tarifa y el importe estimado a quien puede ver tarifas.

## Reglas

- No se borran: se desactivan o se cierra su vigencia.
- No puede haber dos tarifas activas con las mismas dimensiones y fechas encimadas.
- Cada alta o cambio queda en la bitácora (log `settlements`).
