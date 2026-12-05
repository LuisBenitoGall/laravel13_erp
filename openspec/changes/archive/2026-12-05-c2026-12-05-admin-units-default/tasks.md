# Tasks

> UI + endpoint Admin Units default. Catálogo global → R-TEN-05 N/A.
> E2E §4: N/A. Reutiliza `SetDefaultUnit`.

## 1. Backend

- [x] 1.1 Ruta `PUT settings/units/default` + Request (`unit_id`
      required, Unit Active) + controller → `SetDefaultUnit`.
      Verificar Feature: OK ≤1 true; Inactive/vacío 422; sin
      `units.update` 403.
- [x] 1.2 `UnitResource` + table payload exponen `is_default`.
      Verificar Feature table.
- [x] 1.3 Index Inertia: `default_unit_id` + `active_unit_options`.
      Verificar Feature Index props.

## 2. Frontend

- [x] 2.1 CTA derecha de Nueva unidad + modal Select (solo opciones
      Active, required) + submit PUT. Verificar source/UI y refresh
      tabla.
- [x] 2.2 Columna Index: icono `Star` centrado si `is_default`.
      Verificar source/formatter.
- [x] 2.3 i18n es/en/ca. Verificar sin literales / I18nJsonTest.

## 3. Docs + cierre

- [x] 3.1 Docs Admin Units / quitar «UI Admin pendiente» en Catalog.
      Verificar texto.
- [x] 3.2 Suite filtrada verde + Pint dirty + PHPStan.

## Workflow follow-up

- `/opsx:apply` → **25-architecture-review** → 30-testing → `/opsx-archive`.
- E2E 40: no aplica.
