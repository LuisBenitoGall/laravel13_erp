# Spec Delta

## MODIFIED Requirements

### Requirement: Rutas bajo módulo activable
Las rutas de almacenes SHALL quedar bajo `/admin/stocks/stores*` y las
de Inventario bajo `/admin/stocks/inventory*`, incluido el alta de
movimiento y el histórico, con el gate de módulo `stocks` (V-21):
módulo off (capas) bloquea; sin permiso → 403; capas+permiso → OK.
URIs SHALL cumplir R-URL-01. El alta SHALL exigir `inventory.create`.
El histórico SHALL exigir `inventory.view`.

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
