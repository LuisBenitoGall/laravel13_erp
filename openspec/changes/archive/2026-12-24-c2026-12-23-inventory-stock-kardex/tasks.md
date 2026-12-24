# Tasks

## 1. Docs (insumos ya en propose — verificar)

- [x] 1.1 Verificar fichas Inventory y Admin, glosario,
      capabilities-map y module-map; ajustar solo si 20
      detecta desvío vs specs

## 2. Tipos — datos y backend

- [x] 2.1 Migración `stock_movements` (sin `company_id`;
      acronym, name, sign, status, soft delete) — schema
- [x] 2.2 Modelo `StockMovement`, enum signo/status,
      factory — unit de signos
- [x] 2.3 Seeder `EM`/`SM`/`TA`/`DI` idempotente; Index
      no siembra — Feature semilla
- [x] 2.4 Policy + Functionality `stock-movements` en
      `settings`; 5 permisos auto — verificar catálogo
- [x] 2.5 CRUD HTTP `/admin/settings/stock-movements*`;
      acrónimo/signo inmutables; no borrar sembrados ni
      usados — Feature CRUD, 403, V-21 settings
- [x] 2.6 Menú Configuración ítem tipos — Feature SA ve
      el ítem; URI `/admin/settings/stock-movements`

## 3. Tipos — frontend

- [x] 3.1 Index ServerTable + modal Create/Edit + toggle
      + delete; i18n es/en/ca — Feature Inertia Index
- [x] 3.2 form-layout-polish en el modal — verificar
      alineación de campos

## 4. Kardex — datos y backend

- [x] 4.1 Migración `stocks` D4 (sin soft delete;
      decimal 20,3; bin nullable) — schema
- [x] 4.2 Modelo `Stock` + factory; sin SoftDeletes —
      verificar
  - Subtarea: `EntityCompletenessTest` exceptúa HTTP/UI
    de `Stock` (kardex persistible sin Functionality).
- [x] 4.3 Action `RecordStock`: invariantes D6; saldo
      almacén; negativo; `s`/`r`/`y`; rechazo `x`,
      Inactive, sin stock_management, tenant — Feature
      Action
- [x] 4.4 Unidad base o default global; snapshot
      `unit_id` — Feature producto sin unidad
- [x] 4.5 R-TEN-05: línea de otra company no se apunta
      ni se lee — Feature aislamiento
- [x] 4.6 Sin rutas ni UI de kardex — verificar
      `route:list --path=stocks` sin kardex; Feature
      Stocks sin listado de movimientos

## 5. Vinculaciones (playbook §6 — sí)

- [x] 5.1 V-01 Action mueve stock (kardex; sin
      StockTotal) — cubierto en 4.3
- [x] 5.2 V-07 Functionality `stock-movements.*` —
      cubierto en 2.4
- [x] 5.3 V-08 menú Configuración — cubierto en 2.6
- [x] 5.4 V-20 Auditable create de tipo y línea —
      verificar `created_by`
- [x] 5.5 V-21 Feature plantilla §13 en rutas de tipos
      — cubierto en 2.5
- [x] 5.6 R-TEN-05 kardex — cubierto en 4.5. Catálogo
      global: R-TEN-05 N/A

## 6. Cierre calidad

- [x] 6.1 Pint dirty + PHPStan + tests tipos + RecordStock
      en verde; sin wipe BD local
- [x] 6.2 NonGoals: sin UI kardex, sin `x`, sin
      StockTotal, sin lotes; CRUD almacenes sin kardex

## 7. Correcciones 25 (D5 / V-21)

- [x] 7.1 Feature D5: una sola Unit default; snapshot =
      `$this->unit->id`; `StockTest` verde
- [x] 7.2 `RecordStock`: 0 default → ausente; >1 → rechazo;
      i18n es/en/ca
- [x] 7.3 V-21: `settings` Inactive → 403 en rutas de tipos
- [x] 7.4 Pint dirty + PHPStan + `StockMovementTest` +
      `StockTest` verdes

## 8. Correcciones 25 LOW (R-FE-10 / FormHelpScope / unique)

- [x] 8.1 R-FE-10: Index sin `tableKey`; delete `deleteJson` +
      `removeRow`; alta/edición `reloadNonce`; destroy JSON 204
- [x] 8.2 `FormHelpScope value="stock-movements"` en modales
      Create/Edit
- [x] 8.3 Unique BD `(acronym, deleted_at)`; FormRequest intacto;
      reutilizar acrónimo borrado
- [x] 8.4 Pint dirty + PHPStan + `StockMovementTest` +
      `StockTest` verdes

## Workflow follow-up

- Revisión humana de Luis antes de `/opsx-apply` (D2–D6).
- Tras apply: 25-architecture-review; E2E N/A; 30 archive.
