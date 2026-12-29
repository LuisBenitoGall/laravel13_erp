## Purpose

Contrato persistible del kardex: línea inmutable con
almacén, lote, hueco según mapa y saldo de producto
más almacén más lote. El alta manual vive en el puesto
de movimientos de Inventario. El listado de movimientos
vive en `inventory-stock-history`.

## Requirements

### Requirement: Línea de kardex con lote
Cada línea SHALL informar el lote del producto.
`result` SHALL ser el saldo resultante de ese
producto, en ese almacén, de ese lote. El saldo
de un lote en la company SHALL ser la suma de
sus saldos por almacén. El sistema SHALL
permitir saldo negativo de lote.

#### Scenario: Saldo de lote tras salida
- **WHEN** el lote `1` tiene saldo 10 en un
  almacén y se apunta una resta de 12 de ese
  lote
- **THEN** la línea guarda `result` −2 de ese
  lote en ese almacén

#### Scenario: Mismo lote en dos almacenes
- **WHEN** el lote `1` tiene saldo 9 en el
  almacén A y 3 en el almacén B
- **THEN** el saldo del lote en la company es 12

### Requirement: Línea de kardex inmutable con almacén
El sistema SHALL persistir el kardex como histórico
inmutable. Cada línea SHALL tener `store_id` y tipo de
movimiento. SHALL NOT usar soft delete. Producto sin
`stock_management` SHALL NOT generar línea. Producto,
almacén, lote y línea SHALL ser de la company de sesión
(R-TEN-05). Un tipo Inactive SHALL NOT generar línea.
Un almacén Inactive SHALL NOT generar línea. Este corte
de alta SHALL persistir tipos `s`, `r`, `y` y
traspaso `x` entre almacenes distintos. Cada línea
SHALL guardar la operación efectiva `s` o `r` aplicada
en ese almacén. Cada línea SHALL informar el lote.

#### Scenario: Sin stock_management
- **WHEN** se intenta apuntar stock de un producto con
  `stock_management` falso
- **THEN** la operación se rechaza y no hay línea nueva

#### Scenario: Aislamiento tenant
- **WHEN** se apunta o lee una línea de kardex
- **THEN** solo aplica la company de sesión (R-TEN-05)

#### Scenario: Traspaso fuera de este corte
- **WHEN** se intenta apuntar un tipo de signo `x`
- **THEN** la operación se acepta si origen y destino
  son almacenes distintos de la company de sesión

#### Scenario: Almacén Inactive
- **WHEN** se intenta apuntar stock en un almacén
  Inactive
- **THEN** la operación se rechaza

### Requirement: Hueco según mapa e Inactive
Si el almacén no tiene mapa, la línea SHALL dejar el
hueco vacío y SHALL rechazar un hueco informado. Si
tiene mapa, la línea SHALL informar un hueco Active de
ese almacén. Un hueco Inactive SHALL NOT usarse. Un
almacén Inactive SHALL NOT recibir línea.

#### Scenario: Almacén sin mapa
- **WHEN** se apunta stock en un almacén sin mapa
- **THEN** la línea queda con almacén y sin hueco

#### Scenario: Almacén con mapa sin hueco
- **WHEN** se apunta stock en un almacén con mapa sin
  informar hueco
- **THEN** la operación se rechaza

#### Scenario: Hueco Inactive
- **WHEN** se intenta usar un hueco Inactive
- **THEN** la operación se rechaza

### Requirement: Saldo de almacén guardado
El `result` de cada línea SHALL ser el saldo de
ese lote en ese almacén, no el saldo del almacén.
El saldo del almacén SHALL ser la suma de los
`result` vigentes de los lotes de ese producto en
ese almacén. `s` e `y` SHALL aumentar el saldo
del lote. `r` SHALL disminuirlo. En un traspaso
`x`, el origen SHALL disminuir y el destino SHALL
aumentar. El sistema SHALL permitir saldo
negativo. La cantidad SHALL ser mayor que cero.
qty y saldo SHALL usar decimal de cantidad.

#### Scenario: Saldo tras salida
- **WHEN** el almacén tiene saldo 10 y se apunta una
  resta de 12
- **THEN** el saldo del almacén queda en −2 y la
  línea guarda el `result` del lote tocado

#### Scenario: Devolución interna suma
- **WHEN** se apunta una línea de tipo `y`
- **THEN** aumenta el saldo del lote asignado y
  el saldo del almacén

### Requirement: Unidad de la cantidad
La cantidad SHALL interpretarse en la unidad base del
producto si tiene unidades adoptadas. Si no tiene,
SHALL aplicarse la Unit global por defecto. La línea
SHALL guardar la unidad aplicada.

#### Scenario: Producto sin unidad
- **WHEN** se apunta stock de un producto sin unidad
- **THEN** la cantidad usa la Unit global por defecto

### Requirement: Sin UI de kardex en este corte
Este capability SHALL NOT exponer un menú propio de
kardex. El histórico de movimientos SHALL vivir en
Inventario según `inventory-stock-history`. El alta
manual SHALL vivir en el puesto de movimientos según
`inventory-stock-movements`. La consulta de saldo de
existencias SHALL vivir en
`inventory-stock-inventory`. El CRUD de almacenes
SHALL mostrar existencias según ese capability.

#### Scenario: Sin UI de kardex
- **WHEN** un actor recorre Stocks en este corte
- **THEN** el histórico de movimientos se consulta
  desde Inventario
