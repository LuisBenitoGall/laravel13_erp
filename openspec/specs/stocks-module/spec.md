## Purpose

Module SaaS `stocks` (Optional) con Functionalities `stores` e
`inventory`, menú data-driven y acceso HTTP acotado a las tres
capas más permisos.

## Requirements

### Requirement: Module stocks y Functionality stores
El sistema SHALL registrar el Module slug `stocks` (level Optional) con
labels i18n y Functionalities `stores` e `inventory`. `stores` SHALL
tener permisos `stores.view`, `stores.viewAny`, `stores.create`,
`stores.update`, `stores.delete`. `inventory` SHALL tener
`inventory.view`, `inventory.viewAny`, `inventory.create`,
`inventory.update`, `inventory.delete`. Comodín `stocks.access`.
Tres capas SaaS. Optional SHALL NOT auto-autorizarse al crear company.
El menú SHALL listar Almacenes y después Inventario.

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

### Requirement: Rutas bajo módulo activable
Las rutas de almacenes SHALL quedar bajo `/admin/stocks/stores*` y las
de Inventario bajo `/admin/stocks/inventory*`, incluido el puesto de
movimientos y el histórico, con el gate de módulo `stocks` (V-21):
módulo off (capas) bloquea; sin permiso → 403; capas+permiso → OK.
URIs SHALL cumplir R-URL-01. El alta SHALL exigir `inventory.create`.
El histórico SHALL exigir `inventory.view`.
`/admin/stocks/inventory/create` SHALL NOT formar parte de las rutas.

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
