# Spec Delta

## MODIFIED Requirements

### Requirement: Línea de kardex inmutable con almacén
El sistema SHALL persistir el kardex como histórico
inmutable. Cada línea SHALL tener `store_id` y tipo de
movimiento. SHALL NOT usar soft delete. Producto sin
`stock_management` SHALL NOT generar línea. Producto,
almacén y línea SHALL ser de la company de sesión
(R-TEN-05). Un tipo Inactive SHALL NOT generar línea.
Un almacén Inactive SHALL NOT generar línea. Este corte
de alta SHALL persistir tipos `s`, `r`, `y` y
traspaso `x` entre almacenes distintos. Cada línea
SHALL guardar la operación efectiva `s` o `r` aplicada
en ese almacén.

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

### Requirement: Saldo de almacén guardado
Cada línea SHALL guardar el saldo resultante de ese
producto en ese almacén. `s` e `y` SHALL aumentar el
saldo. `r` SHALL disminuirlo. En un traspaso `x`, el
origen SHALL disminuir y el destino SHALL aumentar.
El sistema SHALL permitir saldo negativo. La cantidad
SHALL ser mayor que cero. qty y saldo SHALL usar
decimal de cantidad.

#### Scenario: Saldo tras salida
- **WHEN** el almacén tiene saldo 10 y se apunta una
  resta de 12
- **THEN** la línea guarda saldo −2

#### Scenario: Devolución interna suma
- **WHEN** se apunta una línea de tipo `y`
- **THEN** el saldo del almacén aumenta

### Requirement: Sin UI de kardex en este corte
Este capability SHALL NOT exponer listado de
movimientos. El alta manual SHALL vivir en Inventario
según la oleada de alta. La consulta de saldo de
existencias SHALL vivir en `inventory-stock-inventory`.
El CRUD de almacenes SHALL mostrar existencias según
ese capability.

#### Scenario: Sin UI de kardex
- **WHEN** un actor recorre Stocks en este corte
- **THEN** no hay listado de movimientos
