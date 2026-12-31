# Spec Delta

## MODIFIED Requirements

### Requirement: Almacenes del artículo
Con el artículo cargado, el sistema SHALL
listar almacenes Active con saldo (suma de
lotes). El formulario SHALL aparecer al elegir
almacén. Si `batch_management`, el formulario
SHALL pedir lote según entrada/devolución
(obligatorio, elegir o crear) y
salida/traspaso (opcional; si no, FIFO). Si
el flag está apagado, SHALL NOT pedir lote.

#### Scenario: Formulario al elegir almacén
- **WHEN** un actor autorizado elige un almacén
  del artículo cargado
- **THEN** aparece el formulario de movimiento
  de ese almacén

#### Scenario: Almacén a cero visible
- **WHEN** el artículo no tiene movimientos en un
  almacén Active
- **THEN** ese almacén se lista con saldo 0

#### Scenario: Formulario con flag de lotes
- **WHEN** el producto tiene `batch_management`
- **THEN** el formulario incluye selector de
  lote

#### Scenario: Formulario sin flag
- **WHEN** el producto tiene `batch_management`
  falso
- **THEN** el formulario no pide lote

## ADDED Requirements

### Requirement: Selector de lote en el puesto
Las props del puesto SHALL incluir
`product.batch_management`, el contexto de
lote y `can.create_lot`. Tras Guardar el
redirect SHALL recordar el lote (query
`lot`) junto a producto, almacén, tipo y
celda.

#### Scenario: Recordar lote tras Guardar
- **WHEN** un actor guarda un movimiento con
  lote elegido
- **THEN** el puesto vuelve con ese lote
  precargado

### Requirement: Listado de lotes del puesto
El listado de lotes del producto SHALL vivir
en `/admin/stocks/inventory/products/{product}/lots`,
exigir `inventory.create` y `module:stocks`,
y responder `{data:[{id,code}]}` de lotes
vivos, orden `LOWER(code)` asc y `id`. Un
actor con `inventory.create` y sin
`lots.view` SHALL poder elegir lote.
Producto ajeno,
trashed, sin `stock_management` o sin
`batch_management` SHALL responder 404.

#### Scenario: Selector sin lots.view
- **WHEN** un actor con `inventory.create` y
  sin `lots.view` pide los lotes del producto
  en el puesto
- **THEN** recibe la lista `{data:[{id,code}]}`

#### Scenario: Listado de lotes de producto ajeno
- **WHEN** un actor pide los lotes del puesto
  de un producto de otra company
- **THEN** recibe 404
