# Spec Delta

## MODIFIED Requirements

### Requirement: Module stocks y Functionality stores
El Module `stocks` SHALL incluir
Functionalities `stores`, `inventory` y
`lots`. `lots` SHALL tener
`lots.{view,viewAny,create,update,delete}`.
El menú SHALL listar Almacenes, Inventario
y después Lotes.

#### Scenario: Menú con capas y permiso
- **WHEN** el Module está Active, la company autorizada y encendida, y
  el actor tiene `stores.view`
- **THEN** el ítem de menú Almacenes es visible y apunta a
  `/admin/stocks/stores`

#### Scenario: Acceso por permiso
- **WHEN** un actor sin `stores.view` (y sin Super Admin) fuerza el
  Index de almacenes
- **THEN** recibe 403

#### Scenario: Optional no auto-autorizado
- **WHEN** se crea una company nueva
- **THEN** `stocks` no queda autorizado ni encendido solo por el alta

#### Scenario: Menú Inventario
- **WHEN** el Module está Active, autorizado y encendido, y el actor
  tiene `inventory.view`
- **THEN** el ítem Inventario es visible tras Almacenes y apunta a
  `/admin/stocks/inventory`

#### Scenario: Menú Lotes
- **WHEN** el Module está disponible y el
  actor tiene `lots.view`
- **THEN** el ítem Lotes es visible tras
  Inventario y apunta a `/admin/stocks/lots`

### Requirement: Rutas bajo módulo activable
Las rutas de Lotes SHALL vivir bajo
`/admin/stocks/lots*` con gate `stocks`
(V-21). Index `lots.view`; histórico
`lots.viewAny`; alta `lots.create`; borrado
`lots.delete`. El listado de lotes del
puesto SHALL vivir en
`/admin/stocks/inventory/products/{product}/lots`
con `inventory.create`. R-URL-01. Siguen
vigentes almacenes e Inventario bajo
`/admin/stocks`.

#### Scenario: Módulo off
- **WHEN** las capas de `stocks` no permiten acceso para la company de
  sesión
- **THEN** las rutas `/admin/stocks/stores*` no son usables
  (403/denegación de módulo)

#### Scenario: Prefijo admin
- **WHEN** un actor autorizado abre el Index de almacenes
- **THEN** la URI es `/admin/stocks/stores`

#### Scenario: Inventario módulo off
- **WHEN** las capas de `stocks` no permiten acceso
- **THEN** las rutas `/admin/stocks/inventory*` no son usables

#### Scenario: Lotes módulo off
- **WHEN** las capas de `stocks` no permiten
  acceso
- **THEN** `/admin/stocks/lots*` no es usable
