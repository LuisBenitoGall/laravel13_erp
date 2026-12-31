## Purpose

Alta manual de stock desde Inventario: tipos Active,
traspaso entre almacenes y consolidado StockTotal
producto por almacén. El alta HTTP vive en el puesto
de movimientos. El histórico vive en
`inventory-stock-history`. Sin pantalla de
consolidado.

## Requirements

### Requirement: Alta manual desde Inventario
El sistema SHALL ofrecer en el Index de Inventario un
CTA arriba para apuntar un movimiento de stock. SHALL
exigir `inventory.create`. El CTA SHALL abrir el
puesto de movimientos, no la página Create. El
formulario SHALL pedir tipo, cantidad y, si el
almacén tiene mapa, celda. Si
`batch_management`, SHALL pedir lote: en
entrada y devolución obligatorio (existente o
código nuevo); en salida y traspaso opcional.
`lot_id` y `new_lot_code` SHALL ser
mutuamente excluyentes. `lot_code` SHALL
seguir prohibido. Crear lote desde el puesto
SHALL exigir también `lots.create`; sin ese
permiso SHALL responder 403. Elegir `lot_id`
SHALL NOT exigir `lots.create`. Sin flag,
`lot_id` y `new_lot_code` SHALL estar
prohibidos. Las mismas reglas SHALL
aplicarse en `RecordStock` y `TransferStock`.
El artículo se elige en
el puesto. SHALL NOT pedir observaciones. El
producto SHALL poder elegirse aunque aún no figure
en el Index de Inventario. Las URIs SHALL vivir
bajo `/admin/stocks/inventory` (R-URL-01). Tras un
movimiento, si el producto queda a saldo 0 en ese
almacén, SHALL seguir constando en el Index. Tras
Guardar SHALL permanecer en el puesto.

#### Scenario: CTA visible con create
- **WHEN** un actor con `inventory.create` abre el
  Index de Inventario
- **THEN** ve el CTA de alta arriba

#### Scenario: Sin permiso create
- **WHEN** un actor sin `inventory.create` y sin Super
  Admin intenta apuntar un movimiento
- **THEN** recibe 403

#### Scenario: Producto aún no inventariado
- **WHEN** un actor autorizado apunta el primer
  movimiento de un producto con `stock_management`
- **THEN** el producto pasa a constar en Inventario

#### Scenario: Entrada con gestión de lotes
- **WHEN** un actor con `inventory.create`
  apunta una entrada con `batch_management`
- **THEN** debe informar o crear el lote

#### Scenario: Entrada sin lote
- **WHEN** el producto tiene `batch_management`
  y la entrada no informa ni crea lote
- **THEN** el movimiento se rechaza

#### Scenario: Sin flag no pide lote
- **WHEN** el producto tiene `batch_management`
  falso
- **THEN** el formulario no pide lote

#### Scenario: lot_id y new_lot_code juntos
- **WHEN** una entrada con `batch_management`
  envía `lot_id` y `new_lot_code`
- **THEN** el movimiento se rechaza

#### Scenario: new_lot_code en salida
- **WHEN** una salida con `batch_management`
  envía `new_lot_code`
- **THEN** el movimiento se rechaza

#### Scenario: new_lot_code inválido
- **WHEN** una entrada informa `new_lot_code`
  con formato inválido, `1` o duplicado vivo
- **THEN** el error de validación está en
  `new_lot_code`

### Requirement: Tipos Active en el alta
El desplegable de tipos SHALL listar todos los tipos
Active. Un tipo Inactive SHALL NOT ofrecerse. El signo
del tipo SHALL determinar el efecto: `s` e `y` suman,
`r` resta, `x` traspasa entre almacenes. `DI` SHALL
usar el mismo formulario que `EM` y `SM`.

#### Scenario: Lista tipos Active
- **WHEN** un actor autorizado abre el alta
- **THEN** ve todos los tipos Active y no los Inactive

#### Scenario: Devolución interna
- **WHEN** se apunta un tipo `DI` o de signo `y`
- **THEN** el saldo del almacén aumenta

### Requirement: Traspaso entre almacenes
Un tipo de signo `x` SHALL exigir almacén de origen y
de destino distintos. En el puesto, el almacén
elegido SHALL ser el origen. Si un almacén tiene
mapa, SHALL exigir celda de ese almacén. SHALL
persistir la resta en origen y la suma en destino.
SHALL NOT traspasar entre celdas del mismo almacén
en este corte.

#### Scenario: Traspaso con mapas
- **WHEN** se traspasa entre dos almacenes con mapa
- **THEN** origen y destino informan cada uno su celda
  y el saldo de origen baja y el de destino sube

#### Scenario: Mismo almacén rechazado
- **WHEN** se intenta un traspaso con el mismo
  almacén de origen y destino
- **THEN** la operación se rechaza

### Requirement: StockTotal al apuntar
Al persistir un movimiento, el sistema SHALL
actualizar `StockTotal` con grano producto + almacén.
El consolidado SHALL ser la suma de los saldos
vigentes de los lotes de ese producto en ese
almacén.
Este corte SHALL NOT exponer pantalla de `StockTotal`.
El consolidado SHALL ser de la company de sesión
(R-TEN-05).

#### Scenario: Consolidado tras entrada
- **WHEN** se apunta una entrada de un producto en un
  almacén
- **THEN** `StockTotal` de ese producto y almacén
  refleja la suma de sus lotes

#### Scenario: Sin pantalla de consolidado
- **WHEN** un actor recorre Stocks en este corte
- **THEN** no hay pantalla propia de `StockTotal`

#### Scenario: Aislamiento del consolidado
- **WHEN** se apunta o lee `StockTotal`
- **THEN** solo aplica la company de sesión (R-TEN-05)
