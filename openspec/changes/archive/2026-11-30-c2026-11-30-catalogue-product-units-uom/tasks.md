# Tasks

> Evoluciona pivote `product_unit` existente. E2E §4: N/A. R-TEN-05 en
> sync. Sin Functionality nueva.

## 1. Datos

- [x] 1.1 Migración: añadir `is_base` y `factor_to_base` decimal(20,6);
      backfill preferida → base + factor 1. Verificar `migrate` y filas
      previas válidas.
- [x] 1.2 Actualizar relación/casts Product `units()` pivot. Verificar
      model/factory.

## 2. Backend sync

- [x] 2.1 Extender `SyncProductUnitsRequest` (`base_unit_id`, `factors`)
      con invariantes D2. Verificar Feature 422 (sin base, coef ≤0,
      base fuera de set).
- [x] 2.2 Extender `SyncProductUnits` (normaliza base factor=1). Verificar
      Feature sync feliz base≠preferida y base=preferida.
- [x] 2.3 Extender `ProductUnitInertiaData` (is_base, factor_to_base).
      Verificar props Edit.

## 3. Frontend

- [x] 3.1 `ProductUnitsPanel` en 2 columnas: maestro (adoptadas, base,
      coef, preferida) + placeholder cantidades. Verificar source/UI.
- [x] 3.2 i18n es/en/ca (base, coef, placeholder 3b). Verificar sin
      literales hardcodeados.

## 4. Docs + cierre

- [x] 4.1 Actualizar `docs/modules/Catalog.md` (base + coef; MOQ
      pendiente 3b). Verificar texto.
- [x] 4.2 Suite filtrada verde + Pint dirty + PHPStan.

## Workflow follow-up

- `/opsx:apply` → **25-architecture-review** → 30-testing → `/opsx-archive`.
- Siguiente explore/brief: **3b** MOQ + incremento.
- E2E 40: no aplica.
