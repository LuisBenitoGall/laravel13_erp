# Tasks

## 1. Datos — WorksiteLocation

- [x] 1.1 Migración `worksite_locations` (`company_id`, `worksite_id`, `address`, `cp`, `town_id`, `featured`, `status`, audit FKs, softDeletes, índices `(company_id, …)`); verificar `php artisan migrate`
  - Nota 20: `address` NOT NULL (requerido); `cp` y `town_id` nullable (paralelo Workplace). FK `worksite_id` `cascadeOnDelete` (solo actúa en forceDelete del padre; Risks del design).
- [x] 1.2 Model `WorksiteLocation` + enum status + `BelongsToCompany` + Auditable + SoftDeletes + relations (`worksite`, `town`, `company`) + factory; verificar factory crea fila válida
- [x] 1.3 Relación `Worksite::locations()`; verificar eager load básico
- [x] 1.4 Glosario: entrada WorksiteLocation / dirección de centro de coste (≠ Workplace); verificar `glossary.md`

## 2. Backend — Actions, authz, rutas

- [x] 2.1 Actions Create/Update/Delete + ToggleStatus + BulkStatus/BulkDelete con unicidad `featured` por worksite (primera → featured); verificar Feature/unit de featured
- [x] 2.2 FormRequests Store/Update/Bulk + TableRequest; `town_id` exists; verificar validación Feature
- [x] 2.3 Policy/authorize vía `worksites.*` (sin Functionality nueva); Resource con `address_label` (calle, cp, town, province, country) + campos UI; verificar JSON Resource
  - Nota 20 (lectura de D2): table/store/update/toggle/bulk-status = `WorksitePolicy::update` (`worksites.update`); destroy/bulk-delete = `WorksitePolicy::delete` (`worksites.delete`), alineado a Products. En UI, eliminar (fila, masivo y CC) solo se muestra con `can.delete`.
- [x] 2.4 Controller + rutas nested `admin.worksites.locations.*` (+ table, bulk); geo compartido sin 403 a `worksites.update` (D4); verificar `route:list --name=locations`
  - Nota 20 (variante D4 elegida, la más corta): sin rutas geo nuevas; el gate de `WorkplaceController::authorizeGeographyCascade` admite también `worksites.update` y el modal consume `/admin/companies/workplaces/geo/*`.
- [x] 2.5 Test R-TEN-05 cross-company location; verificar aislamiento
- [x] 2.6 Test V-20 Auditable en create/update location (o convención proyecto); verificar assert

## 3. Frontend — tab, modal, CTAs Edit

- [x] 3.1 Panel tab Direcciones: ServerTable + massActions + row edit/delete/toggle; sin placeholder; verificar smoke Inertia / Feature table
- [x] 3.2 Modal create/edit (mismo Dialog) con cascada geo + Principal + status; i18n; verificar create/edit Feature o browser smoke
- [x] 3.3 Edit Worksite: estado modal + actions barra «Añadir dirección» (siempre) + «Eliminar» CC (ConfirmDialog → destroy → Index); verificar CTAs y destroy Feature
- [x] 3.4 Tipos TS + claves i18n es/en/(ca); verificar build/tsc o keys usadas

## 4. Docs + registro

- [x] 4.1 Actualizar `docs/modules/Admin.md` (Worksite + fila/nota WorksiteLocation); `module-map.md` si aplica; verificar texto
- [x] 4.2 Suite filtrada Worksite + WorksiteLocation (+ bulk/featured) verde; Pint dirty + PHPStan tocados; `openspec validate c2026-12-08-worksite-locations`
  - Subtarea descubierta: `tests/Architecture/EntityCompletenessTest.php` exime a `WorksiteLocation` del `Pages/Admin/WorksiteLocations/Index.tsx` (CRUD anidado sin Index genérico, igual que `Functionality`; D6).

## Workflow follow-up

- Revisión Luis → `/opsx-apply` → 25 → 30 archive.
- E2E 40: N/A.
- Consumo de dirección principal en facturación/pedidos: change futuro.
