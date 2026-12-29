# Spec Delta

## Purpose

Consulta de existencias de stock: Index producto más
almacén, detalle por celda, tab del almacén y cantidad
en el mapa. Sin histórico ni alta manual.

## ADDED Requirements

### Requirement: Functionality Inventario en Stocks
El sistema SHALL registrar en el Module `stocks` la
Functionality `inventory` con rótulo Inventario, menú
tras Almacenes y permisos `inventory.*`. El Index SHALL
exigir `inventory.view`. El detalle SHALL exigir
`inventory.viewAny`. Las URIs SHALL vivir bajo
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
cantidad y unidad. SHALL NOT listar saldo cero. SHALL
listar saldo negativo. Un producto sin movimientos
SHALL NOT aparecer. El saldo de almacén SHALL ser el
`result` de la última línea de ese producto y almacén.
Las lecturas SHALL aplicar R-TEN-05.

#### Scenario: Solo saldos distintos de cero
- **WHEN** un producto tiene saldo 10 en un almacén y
  saldo 0 en otro
- **THEN** el Index muestra la fila del saldo 10 y no
  la del saldo 0

#### Scenario: Negativo visible
- **WHEN** un producto tiene saldo −2 en un almacén
- **THEN** el Index muestra esa fila con −2

#### Scenario: Guest solo Index
- **WHEN** un actor con `inventory.view` y sin
  `inventory.viewAny` abre Inventario
- **THEN** ve el listado y no abre el detalle de la fila

#### Scenario: Aislamiento tenant
- **WHEN** se lista Inventario
- **THEN** solo aparecen existencias de la company de
  sesión

### Requirement: Detalle de celdas desde Inventario
Al abrir una fila de un almacén con mapa, el sistema
SHALL mostrar las celdas de ese producto en ese almacén
con saldo de celda ≠ 0. El saldo de celda SHALL ser la
suma con signo de las líneas de ese producto, almacén y
celda. Si el almacén no tiene mapa, SHALL mostrar el
saldo del almacén sin tabla de celdas.

#### Scenario: Fila con mapa
- **WHEN** un actor con `inventory.viewAny` abre una
  fila de un almacén con mapa
- **THEN** ve las celdas de ese producto en ese almacén
  con saldo ≠ 0

#### Scenario: Fila sin mapa
- **WHEN** un actor autorizado abre una fila de un
  almacén sin mapa
- **THEN** ve el saldo del almacén y no una tabla de
  celdas

### Requirement: Existencias en el almacén
El Edit del almacén SHALL ofrecer un tab Existencias.
Con mapa, cada fila SHALL ser producto + celda con
saldo ≠ 0. Sin mapa, cada fila SHALL ser producto con
saldo de almacén ≠ 0 y sin celda. El listado de celdas
de una zona SHALL incluir cantidad = suma de todos los
productos de esa celda. Una celda vacía SHALL seguir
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

### Requirement: Sin histórico ni alta en este corte
Este capability SHALL NOT exponer listado de
movimientos ni alta manual de stock.

#### Scenario: Sin histórico ni alta
- **WHEN** un actor recorre Inventario en este corte
- **THEN** no hay listado de movimientos ni alta
