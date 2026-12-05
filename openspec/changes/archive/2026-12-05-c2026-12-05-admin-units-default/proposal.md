# Proposal

## Why

El flag `units.is_default` y `SetDefaultUnit` ya existen (fallback UoM de
producto sin preferida), pero un admin no puede elegir otra Unit default
desde Configuración → Unidades. Hay que cerrar el aplazamiento de
sale-quantities con la UI acordada (CTA + modal + columna).

## What Changes

- CTA a la derecha de «Nueva unidad» → modal con dropdown de Units
  **Active**; una sola selección obligatoria; submit persiste default.
- Al guardar: única `is_default=true` (reutiliza `SetDefaultUnit`).
- Columna en ServerTable con icono centrado en la fila default.
- Specs `admin-units-catalog` (UI Admin del flag entra en alcance);
  docs; Pest.

## Capabilities

### New Capabilities

_(ninguna)_

### Modified Capabilities

- `admin-units-catalog`: UI para elegir/ver Unit default global.

## Impact

- Admin: `UnitController` (+ ruta set-default), Request, `UnitResource`
  (`is_default`), Index Inertia props (opciones Active + default
  actual), `Units/Index.tsx` (CTA, modal, columna).
- i18n; docs Admin/Catalog nota.
- Sin tocar Product / `product_unit` / `ProductSaleUnit`.
- E2E §4: N/A. Unit es catálogo global → R-TEN-05 N/A.

## Excepciones a standards

Ninguna.
