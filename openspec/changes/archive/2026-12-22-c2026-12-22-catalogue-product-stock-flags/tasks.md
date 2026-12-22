# Tasks

## 1. Docs (insumos ya en propose — verificar)

- [x] 1.1 Verificar ficha `docs/modules/Catalog.md`, glosario
      `stock_management` / `batch_management`, module-map Catalog y
      capabilities-map; ajustar solo si 20 detecta desvío vs specs

## 2. Product — datos

- [x] 2.1 Migración forward: `stock_management` y `batch_management`
      boolean default false en `products`; model fillable + casts
      boolean; factory default false — verificar migrate (sin
      migrate:fresh) y schema
- [x] 2.2 Feature schema/factory: producto nuevo persiste ambos
      false — verde

## 3. Product — backend y authz

- [x] 3.1 `CreateProduct` fuerza ambos false; `StoreProductRequest`
      no acepta flags como input de negocio — verificar Feature alta
      physical y service con flags false
- [x] 3.2 `UpdateProduct` + `UpdateProductRequest`: physical persiste
      flags; sin stock → batch false; service → ambos false;
      `catalogue.update`; toggle/bulk/units/prices no tocan flags —
      verificar Feature de esas invariantes
- [x] 3.3 Props Edit incluyen ambos flags; PUT
      `/admin/products/{product}` — verificar Inertia Edit
- [x] 3.4 Tests: R-TEN-05 update flags cross-company; 403 sin
      `catalogue.update`; Create no deja flags true — verde

## 4. Product — frontend

- [x] 4.1 Edit General: Switch stock solo physical; Switch lotes
      solo si stock on; al apagar stock ocultar lotes y enviar false;
      Create sin switches; i18n es/en/ca; HelpTip products —
      verificar Feature Inertia Create sin flags y Edit physical vs
      service
- [x] 4.2 Index productos sin columnas ni filtros nuevos —
      verificar table/Index sin campos de flags

## 5. Vinculaciones

- [x] 5.1 Confirmar V-01 No (flags no mueven stock) y V-07 No (sin
      permisos nuevos); V-21 sin URI nueva — verificar rutas
      `/admin/products*` iguales y NonGoals de kardex/Batch

## 6. Cierre calidad

- [x] 6.1 Pint dirty + PHPStan + tests del change en verde; sin
      migrate:fresh / wipe BD local
- [x] 6.2 Confirmar NonGoals: Index flags, Functionality Batch,
      `batch.create`, candados por movimientos, lote oculto, kardex

## Workflow follow-up

- Auditoría 25-architecture-review tras `/opsx-apply`.
- E2E rol 40: N/A (design).
- 30-testing + `/opsx-archive` cuando DoD OK.
- Revisión humana de esta propuesta (Luis) **antes** de apply.
- Change futuro: permisos de stock/Batch; volver a este contrato.
