# Spec Delta

## MODIFIED Requirements

### Requirement: Alta manual desde Inventario
El sistema SHALL ofrecer en el Index de Inventario un
CTA arriba para apuntar un movimiento de stock. SHALL
exigir `inventory.create`. El CTA SHALL abrir el
puesto de movimientos, no la página Create. El
formulario SHALL pedir tipo, cantidad y, si el
almacén tiene mapa, celda. SHALL NOT pedir lote
en este corte. El artículo se elige en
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
