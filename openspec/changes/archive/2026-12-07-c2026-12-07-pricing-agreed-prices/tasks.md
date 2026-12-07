## 1. Datos

- [x] 1.1 Migración `customer_product_prices`
      (`customer_provider_id`, `product_id`, `worksite_id` nullable,
      `price` decimal3, softDeletes, FKs; **sin** `provider_id`).
      Verificar migrate.
- [x] 1.2 Modelo `CustomerProductPrice` + factory + relations
      (customerProvider, product, worksite) + scope tenant vía CP
      (`provider_id` de sesión). Verificar unit.
- [x] 1.3 Unicidad de alcance (Action + test; índice/generated column
      si procede) e integridad obra ∈ mismo CP. Verificar Feature/Unit.
- [x] 1.4 R-TEN-05: otro provider no lee/muta. Verificar Pest.

## 2. Backend lookup + Actions

- [x] 2.1 Helper `LookupCustomerProductPrice` (obra → fallback null →
      null). Verificar unit prioridad/fallback/ausencia.
- [x] 2.2 Actions Create/Update/Delete (o upsert) + validación price /
      obra / duplicados. Verificar Feature.
- [x] 2.3 V-20 Auditable en create/update. Verificar log.
- [x] 2.4 Moneda: test/doc que la moneda se lee del ProductPrice
      vigente (sin columna en pactado). Verificar unit o Feature.

## 3. Frontend

- [x] 3.1 N/A — sin UI CRUD cliente/producto (NonGoal). Verificar que
      no se añaden pantallas/rutas de pactados.

## 4. Docs + suite acumulativa

- [x] 4.1 Glosario (`CustomerProductPrice` / precio pactado) +
      `Admin.md` + `Catalog.md` roadmap (F1–F3 hechas; F4–F5
      pendientes; pactado pisa ficha) + `module-map.md`. Verificar
      texto.
- [x] 4.2 Suite filtrada: CustomerProvider + Worksite +
      CustomerProductPrice / Lookup (+ helper ficha si aplica) casos
      F1+F2+F3 verde; Pint dirty; PHPStan tocado.

## Workflow follow-up

- `/opsx:apply` → 25-review → 30-testing → `/opsx-archive`.
- Siguiente: Fase 4 motor de precio de partida (brief explore).
- E2E 40: no aplica.
- UI CRUD pactados: change posterior.
