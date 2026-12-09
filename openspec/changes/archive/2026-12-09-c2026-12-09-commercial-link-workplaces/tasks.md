# Tasks — c2026-12-09-commercial-link-workplaces

## 1. Backend nested

- [x] 1.1 Rutas R-URL-01 bajo
      `customers/{customer}/workplaces` y `providers/{provider}/workplaces`
      (table, store, update, status, destroy); scoped CP binding
- [x] 1.2 Authz: circuito `.view`+`workplaces.view` (table);
      `.update`+workplaces create/update/delete + perímetro
      tutora|propia (D2); prop `can.manage_workplaces`
- [x] 1.3 Reutilizar/adaptar Actions Create/Update/Delete/Status Workplace
      con `company_id` = contraparte (withoutGlobalScope + assert);
      featured ≤1 por contraparte; geo existente
- [x] 1.4 Table JSON columnas alineadas a Index workplaces (name, town,
      featured, status)

## 2. Frontend

- [x] 2.1 Tab Centros de trabajo en Customers/Edit y Providers/Edit
      (componente compartido + ServerTable)
- [x] 2.2 CTA Nuevo + modal create/edit (campos WorkplaceForm MVP, sin
      Delegaciones); toggle/delete row actions si `can.manage_workplaces`
- [x] 2.3 i18n claves tab/acciones/modal

## 3. Docs

- [x] 3.1 Admin.md: tab CP workplaces; tutela; Index sesión no lista
      sedes tutelada
- [x] 3.2 E2E N/A; V-07/V-08 no

## 4. Tests

- [x] 4.1 Misma company_id en cliente y proveedor ⇒ mismas filas
- [x] 4.2 Lectura 403 sin workplaces.view; OK con view+circuito
- [x] 4.3 Tutelada: tutor muta OK; no-tutor 403
- [x] 4.4 Cuenta propia: tercero 403 mutación; sesión=contraparte OK
- [x] 4.5 Index `/workplaces` de tutora no incluye sedes de tutelada
- [x] 4.6 Featured único por company contraparte; soft delete

## 5. Cierre

- [x] 5.1 Pint dirty + tests del change en verde
- [x] 5.2 No migrate:fresh / wipe BD local
