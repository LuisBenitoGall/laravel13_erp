# Tasks

> Renombre FK + override columna en BelongsToCompany. E2E N/A.

## 1. Tenancy support + migración

- [x] 1.1 Extender `BelongsToCompany` con `companyIdColumn()` (default
      `company_id`). Verificar que modelos existentes siguen OK
      (smoke/test tenant genérico o suite filtrada Product/Workplace).
- [x] 1.2 Migración rename `company_id`→`provider_id`,
      `customer_company_id`→`customer_id` + FKs/unique. Verificar
      migrate en test DB.
- [x] 1.3 Modelo `CustomerProvider`: fillable, relations
      `provider()`/`customer()`, override `companyIdColumn`. Verificar
      unit/factory.

## 2. Backend + API

- [x] 2.1 Actions, FormRequests, Controller (join/pluck), Resource
      (`customer_id`, `customer_name`). Verificar Feature create/update
      /table.
- [x] 2.2 Pest `CustomerProviderTest`: R-TEN-05 por `provider_id`,
      errores de validación `customer_id`, bilateral si aplica.
      Verificar suite filtrada verde.

## 3. Frontend + docs

- [x] 3.1 Pages/Form Index: props `customer_id` / `customer_name`.
      Verificar source + request payload.
- [x] 3.2 `Admin.md` + glosario tip si hace falta. Verificar texto.
- [x] 3.3 Pint dirty + PHPStan en tocado; suite filtrada Admin
      CustomerProvider (+ smoke BelongsToCompany) verde.

## Workflow follow-up

- `/opsx:apply` → 25-review → 30-testing → `/opsx-archive`.
- Después: brief Fase 2 Worksite.
- E2E 40: no aplica.
