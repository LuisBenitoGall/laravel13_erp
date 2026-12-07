# Tasks

> Fase 2: slice `Worksite` + pricing unset/override + reset desde
> CustomerProvider. Tests acumulativos F1+F2. E2E §4: N/A.

## 1. Datos — Worksite

- [x] 1.1 Migración `worksites` (`customer_provider_id`, `provider_id`,
      `name`, `status`, `discount_rates`, `margin_rate`, softDeletes).
      Verificar migrate.
- [x] 1.2 Modelo `Worksite` + enum status + factory +
      `companyIdColumn(): provider_id` + relations. Verificar unit.
- [x] 1.3 R-TEN-05 aislamiento por `provider_id`. Verificar Pest.

## 2. Backend pricing + reset

- [x] 2.1 Helper `ResolveEffectiveCustomerPricing` (CP + Worksite? →
      modo + rates/margen|PVP). Verificar unit herencia/sustitución/
      none→PVP.
- [x] 2.2 Actions/Requests CRUD Worksite (overrides opcionales;
      unset = clear). Verificar Feature.
- [x] 2.3 `UpdateCustomerProvider`: al cambiar `pricing_mode`, reset
      pricing de Worksites en la misma TX. Verificar Feature F1+F2.
- [x] 2.4 Policy + rutas nested bajo customers + V-07 permisos
      `worksites.*`. Verificar authz.
- [x] 2.5 V-20 Auditable. Verificar log create/update.

## 3. Frontend

- [x] 3.1 CTA/sección obras en Edit Customer + Index/Create/Edit
      Worksites nested. Verificar source.
- [x] 3.2 Campos override según modo del cliente; i18n es/en/ca.
      Verificar sin literales + form-layout-polish en %.

## 4. Docs + suite acumulativa

- [x] 4.1 `Admin.md`, `Catalog.md` roadmap (F1+F2 hechas),
      `module-map.md`. Verificar texto.
- [x] 4.2 Suite filtrada CustomerProvider + Worksite + helper
      (casos F1+F2) verde; Pint dirty; PHPStan tocado.

## Workflow follow-up

- `/opsx:apply` → 25-review → 30-testing → `/opsx-archive`.
- Siguiente: Fase 3 precio pactado (brief explore).
- E2E 40: no aplica.
