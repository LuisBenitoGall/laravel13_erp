# Tasks

## 1. Docs (insumos ya en propose — verificar)

- [x] 1.1 Verificar ficha `docs/modules/Inventory.md`, glosario
      `has_map` / `StoreZone` / `StoreBin`, module-map Inventory y
      capabilities-map; ajustar solo si 20 detecta desvío vs specs

## 2. Store — opt-in de mapa

- [x] 2.1 Migración forward `stores.has_map` boolean default false;
      modelo fillable + cast boolean; factory default false y estado
      `hasMap()` — verificar migrate (sin migrate:fresh) y schema
- [x] 2.2 `CreateStore` / `UpdateStore` / payload HTTP: alta deja
      `has_map` false; Create/Edit no aceptan encender el mapa —
      verificar Feature alta Store con `has_map` false y UI sin
      control de mapa
- [x] 2.3 Action `EnableStoreMap` (sin ruta): pasa `has_map` a true
      solo en almacén de la company de sesión — verificar unit/feature
      Action y rechazo cross-company

## 3. StoreZone — datos y persistencia

- [x] 3.1 Migración `store_zones` según design D3 (tenant, store_id,
      code, name, template JSON, unique `(store_id, code)`, Auditable,
      softDeletes) + modelo + factory — verificar schema
- [x] 3.2 Action `CreateStoreZone`: exige `has_map`; copia
      `company_id` del Store; normaliza code a mayúsculas; valida
      plantilla D4; unique code — verificar tests de dos plantillas,
      code duplicado, zona sin mapa, plantilla inválida
- [x] 3.3 R-TEN-05 StoreZone: Action/query de company A no persiste
      ni lee zona de almacén de company B — verde
- [x] 3.4 Auditable (V-20) en alta de zona — verificar
      `created_by`/`updated_by`

## 4. StoreBin — datos y persistencia

- [x] 4.1 Migración `store_bins` según design D3 + modelo + factory
      — verificar schema
- [x] 4.2 Action `CreateStoreBin`: exige mapa y zona del mismo
      almacén; code = ruta completa según plantilla D4; unique
      `(store_id, code)` incluso si el hueco previo está soft-deleted;
      mismo code permitido en otro almacén — verificar tests de esos
      escenarios y rechazo de code incoherente
- [x] 4.3 R-TEN-05 StoreBin: company A no persiste ni lee hueco de
      company B — verde
- [x] 4.4 Auditable (V-20) en alta de hueco — verificar
      `created_by`/`updated_by`

## 5. Superficie HTTP y NonGoals

- [x] 5.1 Confirmar que no hay rutas, menú, Functionality, Policy
      HTTP ni páginas de zonas/huecos; `route:list --path=stocks`
      sigue solo stores; Architecture `AdminUriPrefixTest` verde
- [x] 5.2 Confirmar NonGoals: sin generador, canvas, kardex,
      movimientos, `migrate:fresh`

## 6. Vinculaciones (playbook §6 — sí)

- [x] 6.1 V-20 Auditable en StoreZone y StoreBin — cubierto en 3.4
      y 4.4
- [x] 6.2 R-TEN-05 StoreZone y StoreBin — cubierto en 3.3 y 4.3

## 7. Cierre calidad

- [x] 7.1 Pint dirty + PHPStan + tests del change (y alta Store
      existente) en verde; sin wipe de BD local

## 8. Corrección 25 MEDIUM — `store_bins.code` 84 (D4)

- [x] 8.1 Migración forward `store_bins.code` a 84; no reescribir
      `074434`; `CreateStoreBin` persiste código D4 de 84; unique
      intacto; sin tope 64 ni truncado

## 9. Pulido re-25 — D3 84 + LOW / cobertura

- [x] 9.1 Alinear `design.md` D3 `store_bins.code` a string(84)
- [x] 9.2 Quitar `if` muerto `zona_ajena_almacen` en `CreateStoreBin`
- [x] 9.3 Feature PUT Store con `has_map` rechazado; mapa sigue false
- [x] 9.4 i18n `zona_otra_company`; `sessionZone` la usa
- [x] 9.5 Feature código de zona inválido; Feature hueco campa y
      rechazo de código picking sobre campa

## Workflow follow-up

- Revisión humana de Luis antes de `/opsx-apply`.
- Tras apply: 25-architecture-review; E2E N/A; 30 archive.
