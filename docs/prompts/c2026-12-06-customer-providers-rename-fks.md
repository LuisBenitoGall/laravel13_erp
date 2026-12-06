<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-06-customer-providers-rename-fks
Rule: 10-architecture
Summary: Renombrar en `customer_providers` las FK
  `company_id` → `provider_id` y `customer_company_id` → `customer_id`
  (ambas a `companies`), y propagar el cambio a modelo, scopes,
  requests, UI, tests y docs/specs.
Goals:
- Renombrar columnas en BD con migración segura (datos existentes).
- Semántica explícita del vínculo bilateral: **provider** = lado
  vendedor; **customer** = lado comprador; ambas FK a `companies`
  (ej. ACME↔TRUFAX = dos filas invertidas).
- Actualizar modelo `CustomerProvider`, factory, Actions, FormRequests,
  Controller (joins/table), Resource, páginas Inertia, i18n de claves
  de campo si aplica, Pest y docs (`Admin.md`, specs
  `customer-pricing-defaults`).
- Ancla de tenant / `BelongsToCompany`: esta tabla usa **`provider_id`**
  (no `company_id`); 10 documenta la excepción y el cableado del trait
  o scope equivalente.
- Suite verde + Pint + PHPStan en lo tocado.
NonGoals:
- Fase 2 Worksite / defaults CC.
- Cambiar reglas de `pricing_mode` / descuentos / margen.
- Engorde comercial CustomerProvider (riesgo, pagos, SII…).
- Renombrar FKs `company_id` en otras tablas del ERP.
- Rediseñar UI de Clientes más allá de renombrar props/campos.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- testing-best-practices
Notes:
- Origen: `/opsx-explore` al arrancar Fase 2; Luis pide claridad de
  naming antes del slice Worksite.
- Decisión Luis: prefiere `provider_id` + `customer_id` (no
  `provider_company_id` / `customer_company_id`).
- Hoy el trait `BelongsToCompany` hardcodea `company_id`; 10 decide
  extensión del concern vs override local en `CustomerProvider`
  (excepción a standards documentada en design si hace falta).
- Payload front hoy expone `customer_company_id` — hay que alinear a
  `customer_id` (y dejar de hablar de `company_id` del vínculo salvo
  tenant genérico).
- Tras archivar este change → brief Fase 2 Worksite.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.


## ADDED Requirements

### Requirement: Excepción de ancla tenant en CustomerProvider
En `customer_providers`, el perímetro de tenant SHALL anclarse en
`provider_id` (Company vendedora / sesión al gestionar el vínculo), no
en una columna `company_id`. Ambas `provider_id` y `customer_id` SHALL
ser FK a `companies`.

#### Scenario: Aislamiento por provider
- **WHEN** la company de sesión es A
- **THEN** solo se listan/mutan filas con `provider_id` = A

#### Scenario: Vínculo bilateral
- **WHEN** existen filas (provider=ACME, customer=TRUFAX) y
  (provider=TRUFAX, customer=ACME)
- **THEN** cada sesión ve y edita solo su fila como provider


## MODIFIED Requirements

### Requirement: Vínculo comercial cliente del tenant
El sistema SHALL persistir un vínculo `CustomerProvider` por tenant
vendedor (`provider_id`) hacia una Company en rol cliente
(`customer_id`), con como máximo una fila por par
`(provider_id, customer_id)`. El aislamiento de tenant SHALL filtrar por
`provider_id`.

#### Scenario: Alta vínculo
- **WHEN** un actor autorizado crea un cliente comercial eligiendo una
  Company distinta de la de sesión
- **THEN** existe una fila con `provider_id` = company de sesión y ese
  `customer_id`

#### Scenario: Duplicado rechazado
- **WHEN** se intenta crear el mismo par provider–customer otra vez
- **THEN** la operación se rechaza

#### Scenario: Tenant
- **WHEN** se lista o edita clientes comerciales
- **THEN** solo se ven filas del `provider_id` de sesión
