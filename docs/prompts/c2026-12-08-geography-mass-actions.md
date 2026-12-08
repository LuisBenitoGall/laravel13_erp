<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-08-geography-mass-actions
Rule: 10-architecture
Summary: Añadir acciones masivas (activar / desactivar / eliminar) en los
  ServerTable de Países, Provincias y Poblaciones del catálogo geográfico
  Admin (`/admin/settings/countries` y nested).
Goals:
- Index Países, Provincias y Poblaciones: columna de selección +
  `massActions` activar, desactivar y eliminar (patrón Products /
  WorksiteLocations).
- Endpoints bulk-status y bulk-delete por entidad (o equivalente
  canónico que fije 10), bajo `/admin` (R-URL-01).
- Borrado masivo **opción A — todo o nada**: si alguna fila no puede
  borrarse (mismas reglas que el delete unitario: país con provincias
  o tipos IVA; provincia con poblaciones), **no se borra ninguna** y
  se muestra error.
- Activar/desactivar masivo: aplica el status a todas las
  seleccionadas (sin la restricción de hijos del delete).
- Reutilizar permisos y Policies existentes (`countries.*` /
  `provinces.*` / `towns.*`); sin Functionality/menú nuevos.
- Spec delta sobre `admin-geography-catalog` (u organización que
  confirme 10).
NonGoals:
- Cascade delete de hijos al borrar país/provincia.
- Cambiar columnas del listado, seeders, o el CRUD modal existente.
- Otros catálogos Admin (bancos, sectores, etc.).
- Worksite / WorksiteLocation / pricing.
Skills:
- openspec-propose
- laravel-best-practices
- inertia-react-development
- testing-best-practices
Notes:
- Origen: `/opsx-explore`; Luis pide mass en las tres tablas geo;
  elige borrado masivo **A** (todo o nada).
- Hoy: toggle + delete por fila; Actions `DeleteCountry` /
  `DeleteProvince` ya bloquean con ValidationException si hay hijos;
  `DeleteTown` soft-deletea sin ese gate.
- Rutas actuales bajo settings: countries → provinces → towns.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.
  No implementar en este hilo.

## ADDED Requirements

### Requirement: Acciones masivas en catálogo geográfico
El sistema SHALL exponer en los Index ServerTable de Country, Province
y Town acciones masivas de activar, desactivar y eliminar, con
autorización por los permisos Spatie ya existentes de cada entidad.

#### Scenario: Mass status países
- **WHEN** un actor autorizado selecciona varios países y elige
  activar o desactivar
- **THEN** todas las filas seleccionadas quedan con ese status

#### Scenario: Mass status provincias y poblaciones
- **WHEN** un actor autorizado hace lo mismo en Provincias o
  Poblaciones
- **THEN** el status se aplica a todas las seleccionadas de esa tabla

#### Scenario: Mass delete todo o nada
- **WHEN** un actor autorizado intenta eliminar en masa un conjunto
  donde al menos una fila está bloqueada por las reglas unitarias de
  borrado
- **THEN** no se elimina ninguna fila del conjunto y se informa el
  error

#### Scenario: Mass delete permitido
- **WHEN** todas las filas seleccionadas son borrables según las
  reglas unitarias
- **THEN** todas se soft-deletean

#### Scenario: Sin permiso
- **WHEN** un actor sin permiso de update/delete correspondiente
  intenta una acción masiva
- **THEN** la operación se rechaza
