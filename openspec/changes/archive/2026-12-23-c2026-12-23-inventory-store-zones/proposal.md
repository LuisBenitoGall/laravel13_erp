# Proposal

## Why

El contrato del mapa ya persiste zonas, pero el usuario no puede
encender el mapa ni mantener zonas. Sin esa UI el almacén sigue
siendo un saco y no hay camino hacia huecos nombrados.

## What Changes

- Edit de almacén con tabs General y Zonas (`RecordEditLayout`).
- Encender `has_map` desde el tab Zonas. Create sigue sin mapa.
- Alta y edición de `StoreZone` (código, nombre, plantilla) bajo
  el almacén. Functionality sigue `stores`. Sin borrar zonas.
- Código de zona editable: cascada al primer tramo de todos los
  huecos de esa zona, incluidos soft-deleted; abortar si hay
  colisión.
- Plantilla editable solo si la zona no tiene huecos (tampoco
  eliminados).
- Listado ServerTable anidado al almacén. Sin Index global.
- Rutas `/admin/stocks/stores/{store}/…`. Permisos `stores.*`.
- Ficha Inventory y capabilities-map. Sin Functionality nueva.

## Capabilities

### New Capabilities

- `inventory-store-zones`: UI y HTTP de zonas y plantillas en el
  Edit del almacén; encender mapa; rename con cascada; sin baja
  de zona ni CRUD de huecos.

### Modified Capabilities

- `inventory-stores`: Edit pasa a tabs; Create sigue sin mapa;
  el NonGoal de “Edit sin mapa” deja de aplicar al tab Zonas.
- `inventory-store-map-contract`: el contrato persistible sigue;
  deja de prohibir pantallas de zona (siguen prohibidos huecos
  UI, generador, canvas y stock).

## Impact

- Inventory: `UpdateStoreZone`, HTTP enable map / zones, Policy
  `StoreZone`, FormRequests, Resource, Edit tabs, i18n es/en/ca.
- `EnableStoreMap` y `CreateStoreZone` ya existen; se exponen.
- Tests Feature: tabs, enable, unique, cascada, plantilla
  bloqueada, R-TEN-05, V-21, 403. E2E: N/A.
- Sin migración de esquema nueva (tablas ya creadas). Sin
  `migrate:fresh`.
