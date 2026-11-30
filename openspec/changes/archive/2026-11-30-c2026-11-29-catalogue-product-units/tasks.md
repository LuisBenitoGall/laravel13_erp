# Tasks

> Pivote nuevo `product_unit`. E2E §4: N/A. R-TEN-05 en sync. V-07/V-08
> sin Functionality nueva (mutación vía catalogue.update). Catalog →
> Admin Unit = D (mapa).

## 1. Datos + modelo

- [x] 1.1 Migración `product_unit` (`product_id`, `unit_id`, `is_default`,
      unique product+unit). Verificar `migrate`.
- [x] 1.2 Relación `Product::units()` + helper preferida si aplica.
      Verificar factory/test unitario de relación.

## 2. Backend sync

- [x] 2.1 `ProductUnitInertiaData` (options Active + linked con status /
      is_default). Verificar shape en Edit Feature.
- [x] 2.2 `SyncProductUnits` + Request (reglas D2: vacío ok; si hay ids
      default obligatorio ∈ set; nuevas Active). Verificar Feature casos
      feliz / 422 / Inactive nueva.
- [x] 2.3 Ruta `products/{product}/units` + authorize update; R-TEN-05.
      Verificar 403/404 tenant.

## 3. Frontend tab

- [x] 3.1 `ProductUnitsPanel` (checks + Select default + FormActions;
      patrón monedas). Verificar source/UI.
- [x] 3.2 Tab `unidades` en `Products/Edit` tras Documentos; props Edit.
      Verificar tab visible y submit.
- [x] 3.3 i18n es/en/ca. Verificar sin literales hardcodeados.

## 4. Docs + cierre

- [x] 4.1 Actualizar `docs/modules/Catalog.md` + `module-map.md`
      (consumo Unit hecho). Verificar texto.
- [x] 4.2 Suite filtrada verde + Pint dirty + PHPStan.

## Workflow follow-up

- `/opsx:apply` → **25-architecture-review** → 30-testing → `/opsx-archive`.
- E2E 40: no aplica.
