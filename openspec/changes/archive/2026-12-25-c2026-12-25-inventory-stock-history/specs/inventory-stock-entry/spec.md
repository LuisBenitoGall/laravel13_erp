# Spec Delta

## MODIFIED Requirements

### Requirement: Alta manual desde Inventario
El sistema SHALL ofrecer en el Index de Inventario un
CTA arriba para apuntar un movimiento de stock. SHALL
exigir `inventory.create`. El formulario SHALL pedir
producto, tipo, cantidad, almacén y, si el almacén
tiene mapa, celda. SHALL NOT pedir observaciones. El
producto SHALL poder elegirse aunque aún no figure en
el Index de Inventario. Las URIs SHALL vivir bajo
`/admin/stocks/inventory` (R-URL-01). Tras un
movimiento, si el producto queda a saldo 0 en ese
almacén, SHALL seguir constando en el Index.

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
