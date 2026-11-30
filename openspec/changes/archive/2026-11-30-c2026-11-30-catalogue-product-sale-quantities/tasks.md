# Tasks

> Extiende Product + Unit. E2E §4: N/A. CRUD Admin `is_default` = change
> posterior. R-TEN-05 en sync Product.

## 1. Datos

- [x] 1.1 Migración `units.is_default` + backfill Unit slug `unidad`.
      Verificar ≤1 true tras migrate.
- [x] 1.2 Migración `products.moq` y `products.sale_increment`
      decimal(20,2) default 1.00. Verificar factory/casts.
- [x] 1.3 Action `SetDefaultUnit` (unset others + set). Verificar unit/
      Feature.

## 2. Backend Product

- [x] 2.1 Extender `SyncProductUnits` + Request con `moq` /
      `sale_increment` (`gt:0`, decimal 2). Verificar Feature defaults y
      422 ≤0.
- [x] 2.2 Helper `ProductSaleUnit::resolve` (preferida → Unit default).
      Verificar unit tests con/sin preferida.
- [x] 2.3 Props Edit / InertiaData incluyen moq, sale_increment,
      hint UoM resuelta. Verificar Feature Edit.

## 3. Frontend

- [x] 3.1 Columna derecha `ProductUnitsPanel`: inputs MOQ e incremento
      (step 0.01); quitar placeholder. Verificar source/UI.
- [x] 3.2 i18n es/en/ca. Verificar sin literales hardcodeados.

## 4. Docs + cierre

- [x] 4.1 `Catalog.md` + nota Admin Units (`is_default`, CRUD UI
      pendiente). Verificar texto.
- [x] 4.2 Suite filtrada verde + Pint dirty + PHPStan.

## Workflow follow-up

- `/opsx:apply` → **25-architecture-review** → 30-testing → `/opsx-archive`.
- Posterior: change CRUD Units para editar `is_default` en Admin.
- E2E 40: no aplica.
