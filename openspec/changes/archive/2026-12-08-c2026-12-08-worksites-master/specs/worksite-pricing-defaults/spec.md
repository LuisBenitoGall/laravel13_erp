# Spec Delta

## ADDED Requirements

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

## REMOVED Requirements

### Requirement: Worksite mínimo del cliente comercial
**Reason**: El maestro pasa a pertenecer a Company; ya no es hijo de
`CustomerProvider` ni ancla `provider_id` en `worksites`.
**Migration**: Usar capability `worksites` (CRUD Company-owned).

### Requirement: Unset hereda del cliente
**Reason**: Desaparecen campos de pricing en Worksite; no hay estado
unset/override en la fila de obra.
**Migration**: Ficha efectiva = solo CustomerProvider; backlog
tarifa-por-CC si negocio lo retoma.

### Requirement: Valores definidos en CC sustituyen al cliente
**Reason**: Misma retirada de overrides en tabla `worksites`.
**Migration**: Sin sustitución cliente↔CC en ficha; change futuro si
aplica.

### Requirement: UI obras bajo ficha cliente
**Reason**: CRUD de maestro deja de ser nested bajo clientes.
**Migration**: Menú/CRUD `/admin/companies/worksites` (`worksites`).

### Requirement: Tests acumulativos Fase 1 + Fase 2
**Reason**: La matriz F1+F2 de herencia/override/reset deja de ser
contrato de este capability.
**Migration**: Tests del maestro `worksites` + suite pricing sin
overrides de obra.
