# ADR 0008: Correcciones de acarreos con historial de eventos

- **Fecha:** 6 de diciembre de 2026
- **Estado:** Aceptada
- **Requerimientos:** ACA-03; regla 6 de CLAUDE.md

## Contexto

La regla 6 dice que un acarreo nunca se borra ni se sobrescribe y que las correcciones se registran en `haul_events`. A la vez, cortes, tableros y exportaciones necesitan consultar el valor vigente de cada acarreo de forma simple y rápida.

## Decisión

- La fila de `hauls` guarda los **valores vigentes**. Solo cambia a través de las Actions `ValidateHaul`, `RejectHaul` y `CorrectHaul`.
- Lo **capturado en campo queda intacto** en el renglón `created` de `haul_events`, con todos sus valores.
- Cada validación, rechazo y corrección agrega un renglón con **antes, después, motivo y usuario**. Así el valor de cualquier momento se reconstruye desde el historial.
- `haul_events` no se edita ni se borra (el modelo lanza excepción). `Haul` tampoco se borra: se rechaza con motivo.
- Un acarreo con `settlement_id` (dentro de un corte) ya no se valida, rechaza ni corrige (`HaulLockedException`).

## Alternativa descartada

Dejar la fila original sin tocar y calcular el valor vigente aplicando las correcciones en cada consulta. Es más fiel a la letra de la regla, pero complica y vuelve lentos los cortes, filtros y totales, sin dar más información que el historial actual.

## Consecuencias

- La fuente de verdad del pasado es `haul_events`. Una exportación o auditoría que necesite "lo que capturó el checador" lo lee del renglón `created`.
- Si se agregan campos corregibles, deben incluirse en `CorrectHaul::FIELDS` y en el resumen del historial.
