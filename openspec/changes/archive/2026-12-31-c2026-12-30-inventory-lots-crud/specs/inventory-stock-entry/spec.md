# Spec Delta

## MODIFIED Requirements

### Requirement: Alta manual desde Inventario
El CTA SHALL abrir el puesto. SHALL exigir
`inventory.create`. El formulario SHALL pedir
tipo, cantidad y celda si hay mapa. Si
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
URIs bajo `/admin/stocks/inventory`
(R-URL-01).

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
