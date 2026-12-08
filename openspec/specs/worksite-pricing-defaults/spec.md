## Purpose

Histórico del slice F2 de defaults de pricing en Worksite. Tras el
maestro Company-owned, `worksites` ya no almacena rates; la ficha de
tarifa vive en CustomerProvider y la tarifa-por-CC queda como backlog.

## Requirements

### Requirement: Worksite sin defaults de tarifa en ficha
El sistema SHALL NOT persistir ni exponer en el maestro Worksite
defaults de pricing (`discount_rates`, `margin_rate` u overrides de
modalidad). El CC es maestro Company-owned; la tarifa-por-obra, si se
recupera, SHALL vivir en un change posterior fuera de `worksites`.

#### Scenario: Docs / backlog pricing
- **WHEN** se actualicen docs tras este change
- **THEN** queda explícito que el CC es maestro de empresa y que la
  tarifa-por-obra del slice F2 ya no vive en `worksites`

#### Scenario: Resolución sin override de obra
- **WHEN** se calcula la ficha efectiva de pricing para un cliente con
  Worksite opcional
- **THEN** los rates efectivos son solo los del CustomerProvider (o
  PVP si modalidad `none`), sin leer rates desde la fila Worksite
