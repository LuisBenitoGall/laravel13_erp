# Design

## Context

`CustomerProvider` Fase 1 usa `company_id` + `customer_company_id`.
`BelongsToCompany` hardcodea `company_id`. See proposal.md — Why.

## Goals / Non-Goals

**Goals:**
- Renombre FK sin pérdida de datos ni regresión R-TEN-05.
- API/UI alineada (`customer_id`; nombre display coherente).

**Non-Goals:**
- Worksite, pricing rules, otras tablas.

## Decisions

### D1 — Nombres finales

- `provider_id` → Company vendedora (sesión al gestionar el vínculo).
- `customer_id` → Company compradora.
- Unique `(provider_id, customer_id)` (respetando softDeletes como hoy).
- Display join: `customer_name` (sustituye `customer_company_name` en
  Resource/Index para no arrastrar el prefijo viejo).

### D2 — Extender `BelongsToCompany` (columna override)

```php
protected function companyIdColumn(): string
{
    return 'company_id';
}
```

- `CustomerProvider::companyIdColumn()` → `'provider_id'`.
- `creating` fill + global scope + `belongsToCurrentCompany()` usan
  ese método.
- Alternativa descartada: trait duplicado solo para esta entidad.
- Alternativa descartada: dejar `company_id` y alias accessors (sigue
  confuso en BD).

### D3 — Migración

- `renameColumn` (doctrine/dbal o approach Laravel 13 del proyecto) +
  renombrar FKs/índices unique.
- Verificar en SQLite test + MySQL local.

### D4 — Superficie de código

Actualizar: Model relations (`provider()`, `customer()`), factory,
Create/Update + Requests (`customer_id`), Controller join/pluck,
Resource, Pages Create/Edit/Form/Index, Pest, Admin.md, spec delta.

### D5 — Vinculaciones / E2E

Sin V-07/V-08 nuevos. E2E N/A. R-TEN-05: reafirmar con `provider_id`.

## Risks / Trade-offs

- [Trait tocado] → tests de otros modelos BelongsToCompany deben
  seguir verdes (default `company_id`).
- [Payload breaking front] → change coordinado PHP+TS; no dejar alias
  eternos.

## Migration Plan

Migrate up rename; rollback rename inverso. Sin seed.

## Open Questions

Ninguna.
