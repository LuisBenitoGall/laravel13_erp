# Spec Delta

## Purpose

Contrato persistible del kardex: línea inmutable con
almacén, hueco según mapa y saldo de producto más
almacén. Sin pantallas de consulta ni alta manual.

## ADDED Requirements

### Requirement: Línea de kardex inmutable con almacén
El sistema SHALL persistir el kardex como histórico
inmutable. Cada línea SHALL tener `store_id` y tipo de
movimiento. SHALL NOT usar soft delete. Producto sin
`stock_management` SHALL NOT generar línea. Producto,
almacén y línea SHALL ser de la company de sesión
(R-TEN-05). Un tipo Inactive SHALL NOT generar línea.
Un almacén Inactive SHALL NOT generar línea. Este corte
SHALL persistir tipos `s`, `r` e `y` y SHALL NOT
persistir traspaso `x`.

#### Scenario: Sin stock_management
- **WHEN** se intenta apuntar stock de un producto con
  `stock_management` falso
- **THEN** la operación se rechaza y no hay línea nueva

#### Scenario: Aislamiento tenant
- **WHEN** se apunta o lee una línea de kardex
- **THEN** solo aplica la company de sesión (R-TEN-05)

#### Scenario: Traspaso fuera de este corte
- **WHEN** se intenta apuntar un tipo de signo `x`
- **THEN** la operación se rechaza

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
Cada línea SHALL guardar el saldo resultante de ese
producto en ese almacén. `s` e `y` SHALL aumentar el
saldo. `r` SHALL disminuirlo. El sistema SHALL permitir
saldo negativo. La cantidad SHALL ser mayor que cero.
qty y saldo SHALL usar decimal de cantidad.

#### Scenario: Saldo tras salida
- **WHEN** el almacén tiene saldo 10 y se apunta una
  resta de 12
- **THEN** la línea guarda saldo −2

#### Scenario: Devolución interna suma
- **WHEN** se apunta una línea de tipo `y`
- **THEN** el saldo del almacén aumenta

### Requirement: Unidad de la cantidad
La cantidad SHALL interpretarse en la unidad base del
producto si tiene unidades adoptadas. Si no tiene,
SHALL aplicarse la Unit global por defecto. La línea
SHALL guardar la unidad aplicada.

#### Scenario: Producto sin unidad
- **WHEN** se apunta stock de un producto sin unidad
- **THEN** la cantidad usa la Unit global por defecto

### Requirement: Sin UI de kardex en este corte
Este capability SHALL NOT exponer listado ni alta
manual de kardex. La consulta de saldo vive en oleadas
posteriores. El CRUD de almacenes SHALL NOT mostrar
kardex.

#### Scenario: Sin UI de kardex
- **WHEN** un actor recorre Stocks en este corte
- **THEN** no hay listado ni alta manual de kardex
