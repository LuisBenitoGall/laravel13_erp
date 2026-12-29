# Spec Delta

## Purpose

Maestro de lote por producto y company, lote de
arranque oculto y asignación de lote en el kardex
cuando el puesto aún no pide lote.

## ADDED Requirements

### Requirement: Maestro de lote y nacimiento con cantidad
El sistema SHALL persistir un maestro de lote por
producto y company. Un producto sin movimientos
SHALL NOT tener lotes. El lote SHALL nacer con la
primera cantidad. El lote SHALL NOT guardar un
saldo propio distinto del kardex. Lote y líneas
SHALL ser de la company de sesión (R-TEN-05).

#### Scenario: Catálogo sin cantidad
- **WHEN** un producto con `stock_management` no
  tiene ningún movimiento
- **THEN** no existe lote de ese producto

#### Scenario: Primera entrada crea el lote
- **WHEN** se apunta la primera cantidad de un
  producto con `stock_management`
- **THEN** nace el lote y la línea queda ligada
  a ese lote

#### Scenario: Aislamiento tenant
- **WHEN** se crea o lee un lote
- **THEN** solo aplica la company de sesión
  (R-TEN-05)

### Requirement: Lote de arranque oculto con código 1
Si `batch_management` es falso, el sistema SHALL
usar un único lote de arranque con código `1`,
oculto al usuario. El código `1` SHALL estar
reservado y SHALL NOT usarse como código manual.
Dos productos MAY tener cada uno su lote `1`.

#### Scenario: Primera cantidad sin gestión visible
- **WHEN** se apunta la primera cantidad de un
  producto con `batch_management` falso
- **THEN** nace el lote `1` y la UI no muestra
  el código de lote

#### Scenario: Código 1 reservado
- **WHEN** se intenta crear o informar un lote
  con código `1` fuera del arranque del sistema
- **THEN** la operación se rechaza

### Requirement: Asignación oculta en el puesto
En este corte el puesto SHALL NOT pedir lote.
Una entrada o una devolución `y` SHALL ir al
último lote creado del producto. Si no hay lote,
la entrada SHALL crear el de arranque.

#### Scenario: Entrada sin gestión visible
- **WHEN** se apunta una entrada de un producto
  con `batch_management` falso que ya tiene
  lote `1`
- **THEN** la cantidad suma al lote `1` y el
  formulario no pide lote

#### Scenario: Entrada al último lote creado
- **WHEN** un producto tiene varios lotes,
  `batch_management` está apagado y se apunta
  una entrada
- **THEN** la cantidad suma al último lote
  creado de ese producto

### Requirement: FIFO en salida y traspaso sin lote elegido
Si el movimiento no informa lote, una salida
SHALL repartirse por FIFO: primero el lote cuya
mercancía lleva más tiempo en ese almacén. Con
mapa, el FIFO SHALL acotarse a la celda elegida.
Un gesto MAY generar varias líneas, una por lote,
agrupadas como la misma operación. El descubierto
SHALL quedar negativo en el último lote tocado.
El traspaso SHALL heredar en destino los mismos
lotes y cantidades.

#### Scenario: Salida que parte dos lotes
- **WHEN** el almacén tiene lote antiguo 6 y
  lote siguiente 8, y se apunta una salida de
  10 sin elegir lote
- **THEN** el kardex resta 6 del lote antiguo y
  4 del siguiente

#### Scenario: Traspaso hereda códigos
- **WHEN** se traspasa 10 con FIFO que toma 6
  de un lote y 4 de otro
- **THEN** el destino recibe 6 y 4 de esos
  mismos lotes

#### Scenario: Descubierto negativo
- **WHEN** los lotes del ámbito suman 10 y se
  apunta una salida de 15
- **THEN** los lotes se vacían y el último
  lote tocado queda en −5

### Requirement: Apagar y reencender batch_management
El sistema SHALL permitir apagar
`batch_management` con varios lotes. Con el flag
apagado, los movimientos SHALL NOT pedir lote.
El kardex SHALL conservar saldos por lote para
la foto al reencender. La UI de aviso e
instantánea SHALL NOT formar parte de este corte.

#### Scenario: Apagar con varios lotes
- **WHEN** un producto con varios lotes guarda
  `batch_management` falso
- **THEN** el flag queda apagado y los lotes
  siguen con su saldo

#### Scenario: Movimiento con flag apagado
- **WHEN** con `batch_management` apagado se
  apunta una salida
- **THEN** el puesto no pide lote y el kardex
  registra el FIFO por lote

### Requirement: Sin UI de lotes en este corte
Este capability SHALL NOT exponer menú, CRUD,
patrones ni selector de lote. URIs autenticadas
de Inventario SHALL seguir bajo `/admin`
(R-URL-01).

#### Scenario: Sin pantallas de lote
- **WHEN** un actor recorre Stocks en este corte
- **THEN** no hay alta ni listado de lotes

### Requirement: Líneas de kardex de prueba
Las líneas de kardex actuales del entorno de
trabajo MAY eliminarse: son pruebas. Este corte
SHALL NOT exigir reasignarlas al lote `1`.

#### Scenario: Arranque sin líneas viejas
- **WHEN** se aplica este corte sobre el kardex
  de prueba
- **THEN** pueden borrarse las líneas actuales
  y los lotes nacen con cantidades nuevas
