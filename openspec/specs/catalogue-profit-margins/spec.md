## Purpose

Maestro de márgenes de beneficio (`ProfitMargin`) por Company: un
porcentaje de margen nombrado, CRUD bajo Catálogo y menú «Márgenes de
beneficio», sin asignación a clientes ni centros de coste.

## Requirements

### Requirement: ProfitMargin por Company
El sistema SHALL persistir márgenes de beneficio en `profit_margins`
con `company_id`, `name`, `slug`, `description` nullable,
`margin_rate` (porcentaje en `[0, 100]`), `status` Active/Inactive,
Auditable y soft delete. Listados y mutaciones SHALL respetar
R-TEN-05.

#### Scenario: Alta con margen
- **WHEN** un actor autorizado crea un margen de beneficio con nombre
  y porcentaje 25
- **THEN** existe una fila ProfitMargin Active de su company con
  `margin_rate` 25

#### Scenario: Aislamiento tenant
- **WHEN** un actor intenta operar un margen de otra company
- **THEN** la operación no aplica (R-TEN-05)

### Requirement: Slug auto e inmutable
El slug SHALL generarse en servidor desde el nombre en el alta
(UniqueSlug por company entre no eliminados). Tras el alta el slug
SHALL ser inmutable en update.

#### Scenario: Create genera slug
- **WHEN** se crea un margen «Estándar 20»
- **THEN** el slug queda derivado del nombre y único en la company

#### Scenario: Update no cambia slug
- **WHEN** se renombra el margen
- **THEN** el slug permanece el del alta

### Requirement: CRUD ServerTable bajo /products/profit-margins
El sistema SHALL exponer Index `<ServerTable>`, Create, Edit y soft
delete bajo `/admin/products/profit-margins*` con Policy y permisos
`profit-margins.*`. Label UI del porcentaje SHALL referir margen de
beneficio (no «Descuento»). URIs SHALL cumplir R-URL-01. El Edit
SHALL usar tabs General y Productos Premium
(`catalogue-premium-products`). Create SHALL permanecer sin tabs.

#### Scenario: Index Tabulator
- **WHEN** un actor con `profit-margins.view` abre el Index
- **THEN** ve el listado ServerTable de márgenes de su company

#### Scenario: Create Edit Delete
- **WHEN** un actor autorizado crea, edita o elimina un margen
- **THEN** la mutación aplica solo a registros de su company de sesión

### Requirement: Sin asignación ni bridge pricing
Este capability SHALL NOT asignar márgenes a CustomerProvider ni a
Worksite, ni embeber rates en ficha. El motor de partida MAY leer
Productos Premium del margen (`catalogue-premium-products`). SHALL
NOT reabrir pricing en Edit de Mis centros de coste.

#### Scenario: Sin pivotes ni cambios F1–F4
- **WHEN** se revisan rutas y UI de margen
- **THEN** hay Premium margen×producto; no hay asignación
  margen→cliente / margen→CC en este capability ni pricing en Mis
  centros de coste
