# Tasks — c2026-12-09-commercial-link-worksites

## 1. Backend nested

- [x] 1.1 Rutas R-URL-01 bajo
      `customers/{customer}/worksites` y `providers/{provider}/worksites`
      (table, store, update, status, destroy); scoped CP binding —
      verificar con `php artisan route:list --path=worksites`
- [x] 1.2 Authz D2: table = circuito `.view` + `worksites.view`; store =
      circuito `.update` + `worksites.create` + perímetro
      (tutelada cualquiera | sesión=contraparte); update/status/destroy =
      circuito `.update` + worksites update/delete + perímetro
      (tutora | sesión=contraparte); props `can.create_worksites` y
      `can.manage_worksites` en Edit — verificar con tests 1.5–1.7
- [x] 1.3 Actions Create/Update/Delete/Status Worksite con
      `company_id` = contraparte (`withoutGlobalScope` + assert); create
      del tab fuerza Active; slug único por contraparte — verificar
      factory/feature create Active
- [x] 1.4 Table JSON columnas alineadas a Index worksites (name,
      billing_center, status) — verificar response table nested
- [x] 1.5 Feature: misma company_id en cliente y proveedor ⇒ mismas
      filas; 403 table sin `worksites.view`
- [x] 1.6 Feature tutelada: no-tutor create OK (Active); no-tutor
      update/status/delete 403; tutor lifecycle OK
- [x] 1.7 Feature cuenta propia: tercero 403 en create y lifecycle;
      sesión=contraparte OK; Index `/worksites` de tutora no lista CC
      de tutelada (R-TEN-05 / scope sesión)

## 2. Frontend

- [x] 2.1 Tab Centros de coste en Customers/Edit y Providers/Edit
      (componente compartido + ServerTable) — verificar tab visible en
      ambas fichas
- [x] 2.2 CTA Nuevo si `can.create_worksites`; modal create (name,
      billing_center; status forzado Active) y edit/toggle/delete si
      `can.manage_worksites` — verificar CTAs según props
- [x] 2.3 i18n claves tab/acciones/modal — verificar claves usadas
      resuelven en es

## 3. Docs y cierre

- [x] 3.1 Admin.md: tab CP worksites; create abierto en tutelada vs
      ciclo de vida tutora; Index sesión no lista CC tutelada; E2E N/A;
      V-07/V-08 no
- [x] 3.2 Pint dirty + `php artisan test --compact` filtrado a tests del
      change en verde; sin migrate:fresh / wipe BD local

## Workflow follow-up

- Tras apply: 25-architecture-review → 30-testing / archive.
- Run `/opsx:apply` para implementar.

## Correcciones 25 (LOW)

- [x] Pest Inertia Edit no-tutor: `can.create_worksites=true`,
      `can.manage_worksites=false` (tutora ambas true se mantiene).
- [x] UI granular update/delete (props `can.update_worksite` /
      `can.delete_worksite`): **omitido** — mismo patrón workplaces;
      `allowsManageWorksites` = OR update|delete; panel muestra
      toggle/edit/delete juntos bajo `can.manage_worksites`.
