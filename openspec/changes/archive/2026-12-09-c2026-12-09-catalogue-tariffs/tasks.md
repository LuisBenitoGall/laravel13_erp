# Tasks — c2026-12-09-catalogue-tariffs

## 1. Datos y dominio

- [x] 1.1 Migración `tariffs` (`company_id`, `name`, `slug`,
      `description` nullable, `discount_rate` decimal4, `status`,
      softDeletes, índices tenant/slug) + model `Tariff` Catalog +
      factory + enum status — verificar migrate + factory
- [x] 1.2 Actions Create/Update/Delete + UniqueSlug en create; slug
      inmutable en update; default status Active; validación
      discount_rate `[0,100]` — verificar unit/feature Action

## 2. Backend HTTP y authz

- [x] 2.1 Policy + FormRequests + Controller + Resource + table
      endpoint; rutas `/admin/products/tariffs*` + EnsureModule
      `products` — verificar `route:list --path=tariffs`
- [x] 2.2 Feature: CRUD happy path; 403 sin permiso; R-TEN-05
      cross-company

## 3. Functionality menú y frontend

- [x] 3.1 Seed/realign Functionality `tariffs` bajo Module `products`;
      permisos `tariffs.*`; menú «Tarifas» entre Etiquetas y Artículos
      patrones — verificar menú con `tariffs.view` y oculto sin él
- [x] 3.2 Pages Index ServerTable + Create + Edit (name, Descuento,
      description, status); i18n — verificar UI es
- [x] 3.3 glossary.md Tarifa→`Tariff`/`tariffs`; Catalog.md +
      module-map entidad/menú; nota asignación CP/CC = futuro; E2E N/A

## 4. Cierre

- [x] 4.1 Pint dirty + tests del change en verde; sin migrate:fresh /
      wipe BD local (sí migración forward)

## Workflow follow-up

- Tras apply: 25-architecture-review → 30-testing / archive.
- Run `/opsx:apply` para implementar.

## Correcciones 25 (RETURN TO IMPLEMENTATION)

- [x] Feature `TariffsModuleAccessTest`: matriz V-21 completa (no
      autorizado / Inactive / sin permiso / OK) + dataset index/table/
      create; seeder + menú href + manager; orden tags→tariffs→patrones
- [x] Index: `headerFilterKind: 'select'` en columna estado
  (active/inactive)
