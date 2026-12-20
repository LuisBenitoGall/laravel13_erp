## Purpose

Maestro de tarifas de venta (`Tariff`) por Company: un descuento % sobre
PVP, CRUD bajo Catálogo y menú Tarifas, sin asignación a clientes ni
centros de coste en este capability.

## Requirements

### Requirement: Tariff por Company
El sistema SHALL persistir tarifas en `tariffs` con `company_id`,
`name`, `slug`, `description` nullable, `discount_rate` (porcentaje de
descuento sobre PVP en `[0, 100]`), `status` Active/Inactive, Auditable
y soft delete. Listados y mutaciones SHALL respetar R-TEN-05.

#### Scenario: Alta con descuento
- **WHEN** un actor autorizado crea una tarifa con nombre y descuento
  10
- **THEN** existe una fila Tariff Active de su company con
  `discount_rate` 10

#### Scenario: Aislamiento tenant
- **WHEN** un actor intenta operar una tarifa de otra company
- **THEN** la operación no aplica (R-TEN-05)

### Requirement: Slug auto e inmutable
El slug SHALL generarse en servidor desde el nombre en el alta
(UniqueSlug por company entre no eliminados). Tras el alta el slug
SHALL ser inmutable en update.

#### Scenario: Create genera slug
- **WHEN** se crea una tarifa «Mayoristas»
- **THEN** el slug queda derivado del nombre y único en la company

#### Scenario: Update no cambia slug
- **WHEN** se renombra la tarifa
- **THEN** el slug permanece el del alta

### Requirement: CRUD ServerTable bajo /products/tariffs
El sistema SHALL exponer Index `<ServerTable>`, Create, Edit y soft
delete bajo `/admin/products/tariffs*` con Policy y permisos
`tariffs.*`. Label UI del porcentaje SHALL ser «Descuento». URIs SHALL
cumplir R-URL-01. El Edit SHALL usar tabs General y Productos
Premium (capability `catalogue-premium-products`). Create SHALL
permanecer sin tabs.

#### Scenario: Index Tabulator
- **WHEN** un actor con `tariffs.view` abre el Index
- **THEN** ve el listado ServerTable de tarifas de su company

#### Scenario: Create Edit Delete
- **WHEN** un actor autorizado crea, edita o elimina una tarifa
- **THEN** la mutación aplica solo a registros de su company de sesión

### Requirement: Sin asignación ni exclusiones
Este capability SHALL NOT asignar tarifas a CustomerProvider ni a
Worksite. SHALL gestionar Productos Premium de la tarifa
(`catalogue-premium-products`). SHALL NOT reabrir UI de tarifas en
Edit de Mis centros de coste.

#### Scenario: Sin pivotes de asignación
- **WHEN** se revisan rutas y UI de tarifas
- **THEN** hay Premium tarifa×producto; no hay UI de tarifas en
  `/admin/companies/worksites/{id}/edit`; no hay asignación
  tariff→cliente ni tariff→CC en este capability
