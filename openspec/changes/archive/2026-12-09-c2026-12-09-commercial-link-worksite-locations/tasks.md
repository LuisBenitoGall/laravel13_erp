# Tasks — c2026-12-09-commercial-link-worksite-locations

## 1. Backend nested locations

- [x] 1.1 Rutas R-URL-01 bajo
      `customers|{providers}/{cp}/worksites/{worksite}/locations*`
      (table, store, update, status, destroy, bulk-status,
      bulk-delete); scoped CP + worksite de contraparte — verificar
      `php artisan route:list --path=locations`
- [x] 1.2 Authz D2: table = circuito `.view` + `worksites.view`; store
      = `.update` + `worksites.create` + perímetro (tutelada cualquiera
      | sesión=contraparte); update/status/destroy/bulk =
      `.update` + worksites update/delete + perímetro (tutora |
      sesión=contraparte); props create/manage locations alineadas a
      D2 — verificar con tests 1.4–1.6
- [x] 1.3 Reutilizar Actions Create/Update/Delete/Status/Bulk de
      WorksiteLocation con assert worksite/company contraparte;
      featured único y primera dirección featured — verificar create
      featured default
- [x] 1.4 Feature: misma lista locations vía cliente y proveedor;
      403 table sin `worksites.view`
- [x] 1.5 Feature tutelada: no-tutor create OK; no-tutor
      update/status/delete/bulk 403; tutor lifecycle OK
- [x] 1.6 Feature cuenta propia: tercero 403 create y lifecycle;
      sesión=contraparte OK; worksite ajeno al CP ⇒ 404/403

## 2. Frontend drill-down

- [x] 2.1 Estado dual en tab CC (Customers/Edit y Providers/Edit):
      lista worksites ↔ drill-down locations con cabecera volver +
      nombre CC — verificar navegación ida/vuelta sin cambiar de tab
- [x] 2.2 Parametrizar o envolver `WorksiteLocationsPanel` /
      `WorksiteLocationDialog` con `baseUrl` nested + canCreate /
      canManage; row action «Direcciones» en lista CC; CTA Añadir si
      create; edit/toggle/delete/mass si manage — verificar CTAs según
      props
- [x] 2.3 Modal CC sigue sin locations; i18n claves drill-down /
      direcciones — verificar modal CC y claves en es

## 3. Docs y cierre

- [x] 3.1 Admin.md: drill-down locations en ficha CP; authz create
      abierto vs lifecycle tutora; Edit sesión intacto; E2E N/A;
      V-07/V-08 no
- [x] 3.2 Pint dirty + `php artisan test --compact` filtrado a tests
      del change en verde; sin migrate:fresh / wipe BD local

## Workflow follow-up

- Tras apply: 25-architecture-review → 30-testing / archive.
- Run `/opsx:apply` para implementar.

## Correcciones 25 (MEDIUM + LOW)

- [x] Geo `authorizeGeographyCascade`: `worksites.create` | `worksites.update`;
      PHPDoc + Admin.md; Pest create-only OK + update-only intacto.
- [x] Pest bulk status/delete tutor happy-path; 403 no-tutor intactos.
- [x] `exists` bulk commercial-link filtra también `company_id` contraparte.
