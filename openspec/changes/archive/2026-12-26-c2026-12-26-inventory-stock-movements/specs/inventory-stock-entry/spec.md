# Spec Delta

## MODIFIED Requirements

### Requirement: Alta manual desde Inventario
El sistema SHALL ofrecer en el Index de Inventario un
CTA arriba para apuntar un movimiento de stock. SHALL
exigir `inventory.create`. El CTA SHALL abrir el
puesto de movimientos, no la página Create. El
formulario SHALL pedir tipo, cantidad y, si el
almacén tiene mapa, celda. El artículo se elige en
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
