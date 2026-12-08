# Proposal

## Why

Los Indexes de Países, Provincias y Poblaciones solo permiten activar /
desactivar / eliminar fila a fila. Falta el mismo patrón de acciones
masivas ya usado en Products y WorksiteLocations para operar sobre
selecciones.

## What Changes

- `massActions` (activar, desactivar, eliminar) en los tres ServerTable
  del catálogo geográfico.
- Endpoints `bulk-status` y `bulk-delete` por entidad (Country /
  Province / Town) bajo `/admin/settings/...` (R-URL-01).
- Borrado masivo **todo o nada**: mismas reglas que el delete unitario;
  si una fila está bloqueada, no se borra ninguna.
- Authz: permisos existentes `countries.*` (Province/Town delegan).

## Capabilities

### New Capabilities

- (ninguna)

### Modified Capabilities

- `admin-geography-catalog`: acciones masivas en Indexes Country /
  Province / Town + semántica bulk delete atómica respecto a bloqueos.

## Impact

- Controllers Country/Province/Town, Actions Bulk*, FormRequests,
  routes, tres Index.tsx, tests Feature.
- Sin migraciones, sin Functionality/menú nuevos, sin cascade de hijos.
- E2E §4: N/A.

## Excepciones a standards

Ninguna.
