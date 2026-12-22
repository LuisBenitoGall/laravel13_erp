# Spec Delta

## Purpose

Module SaaS `stocks` (Optional) con Functionality `stores`, menú
data-driven y acceso HTTP acotado a las tres capas más permisos.

## ADDED Requirements

### Requirement: Module stocks y Functionality stores
El sistema SHALL registrar el Module slug `stocks` (level Optional) con
labels i18n y Functionality `stores`, permisos `stores.view`,
`stores.viewAny`, `stores.create`, `stores.update`, `stores.delete` y
comodín `stocks.access`, conforme a las tres capas SaaS. Optional SHALL
NOT auto-autorizarse al crear company.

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

### Requirement: Rutas bajo módulo activable
Las rutas de almacenes SHALL quedar bajo `/admin/stocks/stores*` y el
gate de módulo `stocks` (V-21): módulo off (capas) bloquea; sin permiso
→ 403; capas+permiso → OK. URIs SHALL cumplir R-URL-01.

#### Scenario: Módulo off
- **WHEN** las capas de `stocks` no permiten acceso para la company de
  sesión
- **THEN** las rutas `/admin/stocks/stores*` no son usables
  (403/denegación de módulo)

#### Scenario: Prefijo admin
- **WHEN** un actor autorizado abre el Index de almacenes
- **THEN** la URI es `/admin/stocks/stores`
