# Tasks

## 1. Docs y registro de módulo (insumos ya en propose — verificar)

- [x] 1.1 Verificar ficha `docs/modules/Inventory.md`, glosario
      Store/StoreType/featured, module-map Inventory y
      `capabilities-map.md`; ajustar solo si 20 detecta desvío vs specs
- [x] 1.2 Sembrar Module `stocks` (Optional, Active) + Functionality
      `stores` + permisos `stores.*` + `stocks.access`; Optional no
      auto-autorizar al crear company; menú Almacenes →
      `/admin/stocks/stores` — verificar Feature menú y assert seeder

## 2. Store — datos

- [x] 2.1 Migración `stores` según design D3 (tenant, type, featured,
      geo, medidas decimal3, usable, uniqueSlug índices) + enums
      `StoreType` / status + model `BelongsToCompany` + Auditable +
      SoftDeletes + factory — verificar migrate forward (sin
      migrate:fresh) y schema
- [x] 2.2 UniqueSlug en create; slug inmutable en update; default
      status Active y featured false — verificar unit/feature Action

## 3. Store — backend y authz

- [x] 3.1 Actions Create/Update/Delete/UpdateStatus/MarkFeatured
      (transacción; ≤1 featured por company+tipo; desactivar quita
      featured sin promocionar; guarda tipo si featured; usable D7)
      — verificar tests de Action/Feature de esas invariantes
- [x] 3.2 Policy + FormRequests (type required; town exists; medidas
      > 0) + Controller + Resource + table + geo JSON D6 + rutas
      `/admin/stocks/stores*` en `routes/domains/inventory.php`;
      `bootstrap/app.php` carga inventory con `prefix('admin')`;
      `AdminUriPrefixTest` y listas kernel/architecture incluyen
      `inventory.php` — verificar `route:list --path=stocks` y test
      Architecture
- [x] 3.3 Feature: CRUD happy path; 403 sin permiso; R-TEN-05
      cross-company; tipo obligatorio; tipo no cambia si featured;
      featured por tipología y cero permitido; usable L×A×H; rechazo
      update sin `usable_volume_choice` — verde
- [x] 3.4 Auditable (V-20) en create/update/delete — verificar
      `created_by`/`updated_by` en Feature o assert modelo

## 4. Store — frontend

- [x] 4.1 Pages Index (ServerTable `*/table`) + Create/Edit form kit
      + cascada geo + diálogo usable Recalcular/Conservar + i18n
      es/en/ca; Edit bloquea type si featured — verificar Feature
      Inertia o recorrido: Index lista, alta, edit, featured, delete
- [x] 4.2 `MenuFunctionalityHref` slug `stores` — verificar href del
      menú
- [x] 4.3 Index: featured con icono estrella (patrón v1), sin switch;
      Edit: quitar slug de RecordSummary
- [x] 4.4 Featured y delete persisten sin recargar la vista (R-FE-10)
- [x] 4.5 Formulario Edit: omitir campo slug

## 5. Vinculaciones (playbook §6 — sí)

- [x] 5.1 V-07 permisos sembrados y Policy — verificar 403 sin
      `stores.view` / create / update / delete
- [x] 5.2 V-08 menú Module `stocks` + ítem Almacenes con capas AND
      `stores.view` — verificar menú visible/oculto
- [x] 5.3 V-09 Module Optional `stocks` + tres capas + Mis módulos
      Encender/Apagar — verificar Optional no siempre-on
- [x] 5.4 V-21 Feature plantilla templates-backend §13: módulo off →
      denegado; sin permiso → 403; capas+permiso → OK — verde

## 6. Cierre calidad

- [x] 6.1 Pint dirty + PHPStan + tests del change en verde; sin
      migrate:fresh / wipe BD local
- [x] 6.2 Confirmar NonGoals no implementados (stock, ubicaciones,
      código/teléfono/flags, migración v1)

## 7. Correcciones 25-architecture-review

- [x] 7.1 Delete Index in situ: `deleteJson` + `ctx.removeRow`; destroy
      JSON 204; sin `router.delete` / remount
- [x] 7.2 Unique `(company_id, slug, deleted_at)` migración forward;
      dos altas mismo nombre → slugs distintos; soft delete libera slug
- [x] 7.3 Index `can` create/update/delete; fallback `?? false`
- [x] 7.4 R-TEN-05 PATCH status/featured cruzados → 404
- [x] 7.5 DELETE featured no promociona otro del mismo tipo
- [x] 7.6 `town_id` solo población Active en Store/Update Request
- [x] 7.7 `fieldKey` `width_m` / `height_m`
- [x] 7.8 Geo 200 con solo `stores.update`

## Workflow follow-up

- Auditoría 25-architecture-review tras `/opsx-apply`.
- E2E rol 40: N/A (design).
- 30-testing + `/opsx-archive` cuando DoD OK.
- Revisión humana de esta propuesta (Luis) **antes** de apply.
