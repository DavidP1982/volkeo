# ADR 0009: Tarifas con dimensiones opcionales y la más específica gana

- **Fecha:** 7 de diciembre de 2026
- **Estado:** Aceptada
- **Requerimientos:** COR-01; reglas 8 y 10 de CLAUDE.md

## Contexto

COR-01 pide tarifas por transportista, material, ruta o sitio, cobradas por viaje, m³, tonelada o km. En el piloto la tarifa cambia según la ruta. Un mismo acarreo puede coincidir con varias tarifas (una general y otra para su ruta, por ejemplo) y el sistema debe elegir una sin ambigüedad.

## Decisión

- Una tabla `rates` con cuatro dimensiones opcionales (`route_id`, `carrier_id`, `material_id`, `site_id`). Vacío significa "cualquiera".
- **Gana la más específica**, con prioridad fija ruta > transportista > material > sitio (cada dimensión pesa más que todas las siguientes juntas). Si empatan, gana la de vigencia más reciente.
- La vigencia son días en la zona horaria del cliente: el día del acarreo se calcula con su `occurred_at` convertido a esa zona.
- No se permiten dos tarifas activas con **exactamente** las mismas dimensiones y vigencias encimadas (`SaveRate`). Para cambiar un precio se cierra la vigencia de la anterior y se crea otra, así el historial de precios queda completo.
- Importe con enteros (`Decimal`): precio en centavos × cantidad en milésimas, redondeo medio hacia arriba al centavo. Toneladas = volumen × densidad del material; km = distancia de la ruta del acarreo. Si falta el dato, la tarifa se reporta sin importe y con el motivo.
- `RateResolver` carga las tarifas una vez por instancia para calcular muchos acarreos (cortes) sin una consulta por acarreo.
- El corte (COR-02) guardará en `settlement_lines` la tarifa y el importe aplicados, para que un cambio posterior de tarifa no altere cortes ya hechos.

## Alternativas descartadas

- **Tarifa solo por ruta.** Cubre el piloto pero no COR-01 completo; agregar dimensiones después obligaría a migrar datos.
- **Elegir por orden manual (prioridad editable).** Más flexible, pero más difícil de explicar y de auditar que "la más específica gana".
- **Cálculo con `float`.** Errores de centavos en sumas grandes; la regla 8 pide DECIMAL.
