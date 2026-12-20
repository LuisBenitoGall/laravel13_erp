# Spec Delta — catalogue-tariffs

## MODIFIED Requirements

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
