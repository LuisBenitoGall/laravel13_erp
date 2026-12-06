# Proposal

## Why

Los nombres `company_id` / `customer_company_id` en `customer_providers`
ocultan el vínculo bilateral provider↔customer (ambas FK a
`companies`). Antes de Fase 2 (Worksite) conviene renombrar a
`provider_id` / `customer_id` para que el modelo sea legible.

## What Changes

- Migración: `company_id` → `provider_id`, `customer_company_id` →
  `customer_id` (datos + FKs + unique).
- Propagar renombre en modelo, factory, Actions, FormRequests,
  Controller, Resource, Inertia (props `customer_id`), tests, docs.
- Ancla tenant en **`provider_id`**: extender `BelongsToCompany` para
  columna configurable (default `company_id`; `CustomerProvider` usa
  `provider_id`).
- Actualizar spec `customer-pricing-defaults` + `Admin.md`.

## Capabilities

### New Capabilities

_(ninguna)_

### Modified Capabilities

- `customer-pricing-defaults`: naming FK provider/customer + ancla
  tenant en `provider_id`.

## Impact

- Solo dominio Admin / `CustomerProvider` (+ trait soporte tenancy).
- Sin cambio de reglas pricing_mode.
- E2E §4: N/A. R-TEN-05 sigue (filtrar por `provider_id`).
- Excepción documentada: esta tabla no usa columna `company_id`.

## Excepciones a standards

- `CustomerProvider` ancla tenant en `provider_id` vía
  `BelongsToCompany` con columna override (resto del ERP sigue en
  `company_id`).
