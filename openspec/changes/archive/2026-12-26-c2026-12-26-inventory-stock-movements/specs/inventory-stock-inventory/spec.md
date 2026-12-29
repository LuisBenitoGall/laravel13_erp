# Spec Delta

## MODIFIED Requirements

### Requirement: Index de existencias producto y almacén
El Index SHALL listar existencias con grano producto +
almacén en ServerTable. SHALL mostrar producto, almacén,
cantidad y unidad. SHALL listar saldo cero si el
producto ha tenido movimientos en ese almacén. SHALL
listar saldo negativo. Un producto sin movimientos
SHALL NOT aparecer. El saldo de almacén SHALL ser el
`result` de la última línea de ese producto y almacén.
Las lecturas SHALL aplicar R-TEN-05. El desglose por
celdas SHALL NOT ser necesario en el Index. Con
`inventory.create`, la fila SHALL ofrecer acceso al
puesto con el artículo preseleccionado y sin el
almacén.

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

#### Scenario: Fila abre movimientos
- **WHEN** un actor con `inventory.create` usa el
  acceso de la fila
- **THEN** abre el puesto con ese artículo y sin
  almacén elegido

### Requirement: Sin histórico ni alta en este corte
La consulta de existencias SHALL ofrecer el histórico
de movimientos según `inventory-stock-history`. El alta
manual SHALL ofrecerse desde el Index hacia el puesto
de movimientos según `inventory-stock-movements`.

#### Scenario: Sin histórico ni alta
- **WHEN** un actor recorre Inventario
- **THEN** hay listado de movimientos desde el CTA de
  histórico y el alta abre el puesto
