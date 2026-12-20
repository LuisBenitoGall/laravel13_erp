# Spec Delta — catalogue-profit-margins

## MODIFIED Requirements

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
