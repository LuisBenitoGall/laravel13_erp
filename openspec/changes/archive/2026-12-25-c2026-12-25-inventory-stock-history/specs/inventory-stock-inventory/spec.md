# Spec Delta

## MODIFIED Requirements

### Requirement: Functionality Inventario en Stocks
El sistema SHALL registrar en el Module `stocks` la
Functionality `inventory` con rótulo Inventario, menú
tras Almacenes y permisos `inventory.*`. El Index SHALL
exigir `inventory.view`. El detalle de celdas SHALL
exigir `inventory.viewAny`. El alta de movimiento SHALL
exigir `inventory.create`. El histórico SHALL exigir
`inventory.view`. Las URIs SHALL vivir bajo
`/admin/stocks/inventory` (R-URL-01) y el gate
`module:stocks`.

#### Scenario: Menú Inventario tras Almacenes
- **WHEN** un actor con `stores.view` e `inventory.view`
  abre Stocks
- **THEN** ve Almacenes e Inventario, en ese orden

#### Scenario: Sin permiso de Inventario
- **WHEN** un actor sin `inventory.view` y sin Super
  Admin fuerza el Index
- **THEN** recibe 403

### Requirement: Index de existencias producto y almacén
El Index SHALL listar existencias con grano producto +
almacén en ServerTable. SHALL mostrar producto, almacén,
cantidad y unidad. SHALL listar saldo cero si el
producto ha tenido movimientos en ese almacén. SHALL
listar saldo negativo. Un producto sin movimientos
SHALL NOT aparecer. El saldo de almacén SHALL ser el
`result` de la última línea de ese producto y almacén.
Las lecturas SHALL aplicar R-TEN-05. El desglose por
celdas SHALL NOT ser necesario en el Index.

#### Scenario: Solo saldos distintos de cero
- **WHEN** un producto tiene saldo 10 en un almacén y
  saldo 0 en otro, habiendo tenido movimientos en ambos
- **THEN** el Index muestra las dos filas, la del
  saldo 10 y la del saldo 0

#### Scenario: Negativo visible
- **WHEN** un producto tiene saldo −2 en un almacén
- **THEN** el Index muestra esa fila con −2

#### Scenario: Guest solo Index
- **WHEN** un actor con `inventory.view` y sin
  `inventory.viewAny` abre Inventario
- **THEN** ve el listado, puede abrir el histórico y
  no abre el detalle de celdas de la fila

#### Scenario: Aislamiento tenant
- **WHEN** se lista Inventario
- **THEN** solo aparecen existencias de la company de
  sesión

### Requirement: Sin histórico ni alta en este corte
La consulta de existencias SHALL ofrecer el histórico
de movimientos según `inventory-stock-history`. El alta
manual SHALL ofrecerse en el Index de Inventario según
la oleada de alta.

#### Scenario: Sin histórico ni alta
- **WHEN** un actor recorre Inventario
- **THEN** hay listado de movimientos desde el CTA de
  histórico y sigue el alta
