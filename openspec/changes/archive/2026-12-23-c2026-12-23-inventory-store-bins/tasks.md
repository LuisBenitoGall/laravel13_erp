# Tasks

## 1. Docs (insumos ya en propose — verificar)

- [x] 1.1 Verificar ficha `docs/modules/Inventory.md`, glosario
      StoreBin, capabilities-map y module-map; ajustar solo si
      20 detecta desvío vs specs

## 2. StoreBin — datos

- [x] 2.1 Migración `store_bins.status` default `active`; enum
      `StoreBinStatus` + cast; factory default Active —
      verificar `Schema::hasColumn` y alta factory Active
- [x] 2.2 Adaptar `CreateStoreBin` y `StoreBinTest` de contrato:
      tramos o código compuesto interno; alta Active; unique
      withTrashed — tests de contrato en verde

## 3. StoreBin — backend HTTP

- [x] 3.1 Policy `StoreBin` (company + `stores.update` del
      padre); FormRequests store (segments) y table; Resource
      con `status`; binding `{zone}`/`{bin}` scoped —
      verificar 404 si zona o hueco de otro padre
- [x] 3.2 Rutas design D3 en `inventory.php` (`table` antes);
      sin PUT de código ni DELETE — verificar `route:list
      --path=stocks` y `AdminUriPrefixTest`
- [x] 3.3 `UpdateStoreBinStatus` transaccional; PATCH status
      Active↔Inactive; unique intacto — Feature desactivar
      conserva código
- [x] 3.4 Controller index Inertia + table ServerTable scoped
      a la zona; store compone código — Feature alta
      `PCK-A-03-02-B`, tramos incompletos, unique, `code`
      libre rechazado
- [x] 3.5 R-TEN-05 + 403 sin `stores.update` + V-21 módulo
      off en rutas nested de bins — verde
- [x] 3.6 Auditable en create/status de hueco — verificar
      `created_by` / `updated_by`

## 4. StoreBin — frontend

- [x] 4.1 Fila de zona: acción Huecos (`actionsColumnSlots`
      2); Edit lee `?tab=zonas` — Feature Inertia fila abre
      listado de esa zona
- [x] 4.2 Página nested: ServerTable código/status; diálogo
      alta por tramos según plantilla; zona fija; preview
      código; sin editar código ni borrar; i18n es/en/ca —
      Feature recorrido
- [x] 4.3 Toggle Active/Inactive refresca la fila in situ
      (R-FE-10) — verificar sin remount

## 5. Vinculaciones (playbook §6 — sí)

- [x] 5.1 V-07 Policy `StoreBin` + `stores.update` (sin
      permisos nuevos) — cubierto en 3.5
- [x] 5.2 V-20 Auditable create/status hueco — cubierto en 3.6
- [x] 5.3 V-21 Feature plantilla §13 en rutas nested bins —
      cubierto en 3.5
- [x] 5.4 R-TEN-05 StoreBin HTTP — cubierto en 3.5

## 6. Cierre calidad

- [x] 6.1 Pint dirty + PHPStan + tests del change (Store +
      Zone + Bin) en verde; migrate aditivo; sin wipe BD
      local
- [x] 6.2 NonGoals: sin delete/edición de código de hueco,
      sin generador, sin canvas, sin stock, sin Functionality
      nueva

## 7. Correcciones 25 (LOW)

- [x] 7.1 Diálogo alta: 422 `segments.*` en el Field del tramo
- [x] 7.2 Migración forward `store_bins.status` string(32);
      local varchar(32); `code` 84 intacto

## Workflow follow-up

- Revisión humana de Luis antes de `/opsx-apply` (D6: sin
  edición de código salvo que lo pida).
- Tras apply: 25-architecture-review; E2E N/A; 30 archive.
