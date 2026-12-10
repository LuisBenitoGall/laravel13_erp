# Tasks — c2026-12-10-catalogue-profit-margins

## 1. Datos y dominio

- [x] 1.1 Migración `profit_margins` (`company_id`, `name`, `slug`,
      `description` nullable, `margin_rate` decimal4, `status`,
      softDeletes, índices tenant/slug) + model `ProfitMargin`
      Catalog + factory + enum status — verificar migrate + factory
- [x] 1.2 Actions Create/Update/Delete + UniqueSlug en create; slug
      inmutable en update; default status Active; validación
      `margin_rate` `[0,100]` — verificar unit/feature Action

## 2. Backend HTTP y authz

- [x] 2.1 Policy + FormRequests + Controller + Resource + table
      endpoint; rutas `/admin/products/profit-margins*` + EnsureModule
      `products` — verificar `route:list --path=profit-margins`
- [x] 2.2 Feature: CRUD happy path; 403 sin permiso; R-TEN-05
      cross-company

## 3. Functionality menú y frontend

- [x] 3.1 Seed/realign Functionality `profit-margins` bajo Module
      `products`; permisos `profit-margins.*`; menú «Márgenes de
      beneficio» entre Tarifas y Artículos patrones — verificar
      menú con `profit-margins.view` y oculto sin él; matriz V-21 /
      module access (espejo tariffs)
- [x] 3.2 Pages Index ServerTable + Create + Edit (name, margen %,
      description, status); i18n es/en/ca — verificar UI label
      «Márgenes de beneficio» / % no «Descuento»
- [x] 3.3 glossary.md Margen de beneficio → `ProfitMargin` /
      `profit_margins`; Catalog.md + module-map entidad/menú; nota
      asignación CP/CC = futuro; E2E N/A en design

## 4. Cierre

- [x] 4.1 Pint dirty + PHPStan si toca PHP + tests del change en
      verde; sin migrate:fresh / wipe BD local (sí migración forward)

## Workflow follow-up

- Revisión Luis → `/opsx:apply` → 25 → 30 archive.
- E2E 40: no aplica.
- Bridge FK a CP/CC: change futuro.
