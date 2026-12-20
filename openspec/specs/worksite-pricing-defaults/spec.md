## Purpose

Histórico del slice F2 de defaults de pricing en Worksite. Tras el
maestro Company-owned, `worksites` ya no almacena rates; la ficha de
tarifa vive en CustomerProvider y las asignaciones por CC en
`worksite_provider_tariffs` y `worksite_provider_profit_margins`
(N+default por provider).

## Requirements

### Requirement: Worksite sin defaults de tarifa en ficha
El sistema SHALL NOT persistir ni exponer en la fila maestro
`worksites` columnas de pricing (`discount_rates`, `margin_rate` u
overrides de modalidad). La asignación de tarifas por CC SHALL vivir
en `worksite_provider_tariffs` (N+default por `provider_id`). La
asignación de márgenes por CC SHALL vivir en
`worksite_provider_profit_margins` (N+default por `provider_id`).
Ninguna de las dos SHALL embeberse en `worksites`.

#### Scenario: Docs / backlog pricing
- **WHEN** se actualicen docs tras este change
- **THEN** queda explícito que el CC no guarda % en su fila y que
  los pools son `worksite_provider_tariffs` y
  `worksite_provider_profit_margins` por provider

#### Scenario: Resolución sin override de obra
- **WHEN** se calcula la ficha efectiva de pricing para un cliente
  con Worksite opcional
- **THEN** no se leen rates desde columnas de la fila `worksites`;
  si hay pool de tarifas o márgenes CC×provider según modalidad del
  CP, se usa el default de ese pool según cascada CC→CP→PVP
