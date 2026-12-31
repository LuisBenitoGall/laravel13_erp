## Purpose

Maestro de lote por producto y company, lote de
arranque oculto y asignación de lote en el kardex
cuando el puesto aún no pide lote.

## Requirements

### Requirement: Maestro de lote y nacimiento con cantidad
El sistema SHALL persistir un maestro de lote por
producto y company. Lotes nombrados MAY nacer
vacíos (CRUD o entrada/devolución). El lote `1`
de un producto sin `batch_management` SHALL
nacer con la primera cantidad. El lote SHALL
NOT guardar saldo propio. Lote y líneas SHALL
ser de la company de sesión (R-TEN-05). Un
producto con `batch_management` y sin
movimientos MAY tener lotes vacíos. El código
SHALL guardarse tras trim con el case
informado. La unicidad SHALL ser
case-insensitive por company + producto
(`LOWER(code)`). Un unique de BD SHALL
convertirse en error de validación.

#### Scenario: Catálogo sin cantidad
- **WHEN** un producto con `stock_management` y
  `batch_management` falso no tiene movimientos
- **THEN** no existe lote de ese producto

#### Scenario: Primera entrada crea el lote
- **WHEN** se apunta la primera cantidad de un
  producto con `batch_management` falso
- **THEN** nace el lote `1` y la línea queda
  ligada a ese lote

#### Scenario: Aislamiento tenant
- **WHEN** se crea o lee un lote
- **THEN** solo aplica la company de sesión
  (R-TEN-05)

#### Scenario: Catálogo con flag y lote vacío
- **WHEN** un producto con `batch_management`
  no tiene movimientos y se crea un lote
- **THEN** existe el lote con saldo 0

#### Scenario: Primera cantidad del lote 1
- **WHEN** se apunta la primera cantidad de un
  producto con `batch_management` falso
- **THEN** nace el lote `1` ligado a esa línea

### Requirement: Lote de arranque oculto con código 1
Si `batch_management` es falso, el puesto SHALL
usar el lote `1` oculto. El código `1` SHALL
seguir reservado. Con el flag encendido, el
lote `1` MAY mostrarse en CRUD y selector.
Sin el flag SHALL NOT crearse otro código.
Si el lote `1` está soft-deleted, el arranque
SHALL restaurar ese mismo `Lot` (id e
histórico) en vez de insertar otro.

#### Scenario: Primera cantidad sin gestión visible
- **WHEN** se apunta la primera cantidad de un
  producto con `batch_management` falso
- **THEN** nace el lote `1` y la UI no muestra
  el código de lote

#### Scenario: Código 1 reservado
- **WHEN** se intenta crear o informar un lote
  con código `1` fuera del arranque del sistema
- **THEN** la operación se rechaza

#### Scenario: Flag apagado oculta el 1
- **WHEN** se mueve stock de un producto con
  `batch_management` falso
- **THEN** el puesto no muestra el código `1`

#### Scenario: Flag encendido puede mostrar el 1
- **WHEN** un producto con `batch_management`
  tiene lote `1`
- **THEN** CRUD y selector pueden mostrarlo

#### Scenario: Restore del lote 1 tras borrado
- **WHEN** se borra un lote `1` vacío con el
  flag encendido y luego se apunta una entrada
  con el flag apagado
- **THEN** se restaura el mismo lote `1` y no
  falla el unique

### Requirement: Asignación oculta en el puesto
Si `batch_management` es falso, el puesto SHALL
NOT pedir lote: entrada y `y` al último creado
o al `1` si no hay lote. `lot_id` y
`new_lot_code` SHALL estar prohibidos. Si el
flag es verdadero, entradas y devoluciones
(`s`/`y`, incluidos EM y DI) SHALL exigir
exactamente uno de `lot_id` o `new_lot_code`.
Ambos presentes SHALL rechazarse. Salidas y
traspasos MAY informar `lot_id`; si no, FIFO.
`new_lot_code` SHALL estar prohibido en salida
y traspaso. `lot_code` SHALL seguir prohibido.
`new_lot_code` SHALL exigir `lots.create`; sin
ese permiso SHALL responder 403. Elegir
`lot_id` SHALL NOT exigir `lots.create`. Las
mismas reglas SHALL aplicarse en las Actions,
no solo en el FormRequest. Errores de
`new_lot_code` (formato, `1`, duplicado vivo,
unique) SHALL reportarse en `new_lot_code`.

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

#### Scenario: Flag apagado sin selector
- **WHEN** se apunta una entrada con
  `batch_management` falso
- **THEN** no se pide lote y suma al lote `1`

#### Scenario: Flag encendido pide lote en entrada
- **WHEN** se abre una entrada con
  `batch_management`
- **THEN** el puesto pide elegir o crear lote

#### Scenario: Entrada con new_lot_code vivo duplicado
- **WHEN** la entrada informa `new_lot_code`
  igual a un lote vivo del producto
- **THEN** el movimiento se rechaza en
  `new_lot_code`

#### Scenario: Entrada restaura new_lot_code trashed
- **WHEN** la entrada informa `new_lot_code`
  de un lote soft-deleted del producto
- **THEN** se restaura ese lote y la cantidad
  suma a él

#### Scenario: Crear lote en puesto sin lots.create
- **WHEN** un actor con `inventory.create` y
  sin `lots.create` envía `new_lot_code`
- **THEN** recibe 403

### Requirement: FIFO en salida y traspaso sin lote elegido
Sin lote informado, salida y traspaso SHALL
seguir FIFO (celda si hay mapa) solo sobre
lotes vivos. Con lote elegido, SHALL
acotarse a ese lote. El descubierto de un
lote elegido SHALL quedar negativo en ese
lote. El fallback de descubierto SHALL NOT
usar un lote trashed. SHALL ser
`lastCreatedOrStartup`: si hay algún lote
vivo del producto, el último creado; solo
si no hay ningún lote vivo, crear o
restaurar el `1`. SHALL NOT restaurar el
`1` si hay otros lotes vivos. FEFO SHALL
NOT aplicarse. Crear lote SHALL NOT
ofrecerse en salida ni traspaso. El
traspaso con lote elegido SHALL heredar
ese mismo lote en destino.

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

#### Scenario: Salida eligiendo lote
- **WHEN** se apunta una salida eligiendo un
  lote
- **THEN** el kardex resta solo de ese lote

#### Scenario: Salida sin lote sigue FIFO
- **WHEN** se apunta una salida sin lote
- **THEN** el kardex reparte por FIFO

#### Scenario: Traspaso con lote elegido
- **WHEN** se traspasa eligiendo un lote
- **THEN** origen resta y destino suma ese
  mismo lote

#### Scenario: Descubierto del lote elegido
- **WHEN** el lote elegido tiene saldo 3 y se
  apunta una salida de 5 sobre ese lote
- **THEN** ese lote queda en −2

#### Scenario: FIFO ignora lote trashed
- **WHEN** un lote con histórico se vacía y
  se borra, y luego se apunta una salida
  FIFO sin `lot_id`
- **THEN** no se crea ninguna línea en el
  lote trashed

#### Scenario: Fallback usa último lote vivo
- **WHEN** el almacén no tiene saldo positivo
  y el producto tiene un lote vivo sin
  saldo allí
- **THEN** el descubierto queda en ese
  último lote vivo, no en el `1`

#### Scenario: Fallback crea el 1 sin vivos
- **WHEN** el producto no tiene ningún lote
  vivo y se apunta una salida FIFO sin
  `lot_id`
- **THEN** se crea o restaura el lote `1` y
  el descubierto queda en ese lote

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
Este capability SHALL permitir Functionality
`lots`, CRUD y selector. Patrones de lote
SHALL seguir fuera. URIs bajo `/admin`.

#### Scenario: Sin pantallas de lote
- **WHEN** un actor recorre Stocks en este
  corte
- **THEN** hay Index y alta de Lotes; no hay
  CRUD de patrones de lote

#### Scenario: Hay pantallas de lote
- **WHEN** un actor con `lots.view` recorre
  Stocks
- **THEN** hay Index y alta de Lotes

#### Scenario: Sin patrones de lote
- **WHEN** se revisan rutas de este corte
- **THEN** no hay CRUD de patrones de lote

### Requirement: Líneas de kardex de prueba
Las líneas de kardex actuales del entorno de
trabajo MAY eliminarse: son pruebas. Este corte
SHALL NOT exigir reasignarlas al lote `1`.

#### Scenario: Arranque sin líneas viejas
- **WHEN** se aplica este corte sobre el kardex
  de prueba
- **THEN** pueden borrarse las líneas actuales
  y los lotes nacen con cantidades nuevas

### Requirement: Lote vacío en todos los almacenes
Un lote SHALL considerarse vacío solo si su
saldo es 0 en todos los almacenes. Un neto
company 0 con saldos de signo opuesto en
almacenes distintos SHALL NOT ser vacío.

#### Scenario: Neto cero con signos opuestos
- **WHEN** el lote tiene +5 en el almacén A
  y −5 en el almacén B
- **THEN** el lote no está vacío
