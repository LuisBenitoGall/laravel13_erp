# Spec Delta

## MODIFIED Requirements

### Requirement: Index de existencias producto y almacén
El Index SHALL listar existencias con grano producto +
almacén en ServerTable. SHALL mostrar producto, almacén,
cantidad y unidad. SHALL listar saldo cero si el
producto ha tenido movimientos en ese almacén. SHALL
listar saldo negativo. Un producto sin movimientos
SHALL NOT aparecer. El saldo de almacén SHALL ser la
suma de los `result` vigentes de los lotes de ese
producto en ese almacén. Las lecturas SHALL aplicar
R-TEN-05. El desglose por celdas SHALL NOT ser
necesario en el Index. El desglose por lotes SHALL
NOT ser necesario en el Index. Con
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

#### Scenario: Varios lotes en un almacén
- **WHEN** un producto tiene lote A con `result` 7
  y lote B con `result` 4 en el mismo almacén
- **THEN** el Index muestra cantidad 11 en esa
  fila producto+almacén

### Requirement: Existencias en el almacén
El Edit del almacén SHALL ofrecer un tab Existencias.
Con mapa, cada fila SHALL ser producto + celda con
saldo ≠ 0. Sin mapa, cada fila SHALL ser producto con
saldo de almacén ≠ 0 y sin celda. El saldo de
almacén SHALL ser la suma de los `result` vigentes
de los lotes de ese producto en ese almacén. El
listado de celdas
de una zona SHALL incluir cantidad = suma de todos los
productos de esa celda, usando la operación efectiva
de cada línea. Una celda vacía SHALL seguir
en el mapa con cantidad 0.

#### Scenario: Tab Existencias
- **WHEN** un actor autorizado abre el tab Existencias
  de un almacén con mapa
- **THEN** ve filas producto + celda con saldo ≠ 0

#### Scenario: Tab Existencias sin mapa
- **WHEN** un actor autorizado abre el tab Existencias
  de un almacén sin mapa
- **THEN** ve productos con saldo de almacén ≠ 0 y no
  columna de celda

#### Scenario: Cantidad en listado de celdas
- **WHEN** una celda tiene varios productos
- **THEN** la columna cantidad muestra la suma de
  todos ellos
