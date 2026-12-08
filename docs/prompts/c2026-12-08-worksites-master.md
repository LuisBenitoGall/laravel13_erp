<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-08-worksites-master
Rule: 10-architecture
Summary: Rehacer el maestro Worksite (obra / centro de coste) como entidad de
  Company (`company_id` únicamente), con CRUD completo bajo Empresas y menú
  justo después de Centros de trabajo. Corrige la arquitectura errónea que
  colgaba worksites de `customer_providers` con campos de tarifa.
Goals:
- Sustituir el esquema actual de `worksites` por el maestro acordado:
  `id`, `company_id`, `name`, `slug`, `billing_center` (boolean), `status`,
  `deleted_at` (soft delete). **Sin** `customer_provider_id`, `provider_id`,
  `discount_rates`, `margin_rate` ni otros campos de pricing en esta tabla.
- Invariante de negocio: un CC **pertenece a una empresa**; puede ser
  **utilizado** por muchos clientes/proveedores de esa empresa; la vinculación
  de uso/tarifa **no** es una FK única a `customer_providers` en `worksites`.
- CRUD completo (Index ServerTable + Create/Edit, patrones Admin) bajo el
  módulo Empresas; tenancy `BelongsToCompany` vía `company_id`.
- Menú: ítem de Obras/CC **a continuación de Centros de trabajo**
  (Workplaces → Worksites → …). URIs bajo `/admin` (R-URL-01).
- Retirar el CRUD nested bajo `customers/{customerProvider}/worksites` y la
  UI asociada a overrides de tarifa en obra.
- Migración/datos: alinear o vaciar el slice F2 previo; documentar impacto en
  pricing (ResolveEffective / reset / F4) — la **recolocación de tarifa por
  obra** (si se mantiene como requisito) es **otro change**, no este.
- Actualizar ficha Admin.md / glosario / specs afectadas del maestro Worksite.
NonGoals:
- Circuito clientes/proveedores, tutela (`tutored_by_company_id`), flags
  `b2b`/`b2c`, menú Proveedores, emancipación, avisos al tutor (debate
  aparcado; se retoma después).
- Pivote o tabla de “tarifa por CC en un vínculo” (opción B del debate);
  precios pactados; motor F4 salvo ajustes mínimos para no dejar el árbol
  en rojo si 10 lo exige (preferir stub/compat documentada vs reabrir F4).
- Engorde de obra (dirección, contactos, geo, portal).
- Cambiar el maestro Workplace (centros de trabajo).
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- inertia-react-development
- testing-best-practices
Notes:
- Origen: `/opsx-explore` sobre clientes/proveedores/tutela; Luis detecta que
  `worksites` no puede colgar de `customer_providers` y prioriza rehacer el
  maestro + CRUD antes de seguir el circuito comercial.
- Estado actual en código: Worksite nested bajo customers, overrides de
  pricing F2, Functionality `worksites`, helper
  `ResolveEffectiveCustomerPricing` lee rates de obra. Este change **rompe
  ese contrato** a propósito; pricing por obra = backlog explícito.
- `billing_center`: boolean acordado en explore; semántica fina de UI
  (etiqueta i18n, ¿único billing center por company?) → decide 10 si no
  quedó cerrado (Luis listó el campo; no fijó “solo uno”).
- Status: campo pedido; valores Active/Inactive al estilo maestros Admin
  salvo que 10 documente otro enum.
- Slug: campo pedido; reglas de unicidad (por company) → 10.
- Auditable / V-07/V-08: decide 10 (menú sí implica V-08; permisos
  `worksites.*` ya existían en F2 — realinear rutas/menú).
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.
  No implementar en este hilo.

## ADDED Requirements

### Requirement: Maestro Worksite perteneciente a Company
El sistema SHALL persistir obras/centros de coste en `worksites` con
`company_id` como único ancla de pertenencia, más `name`, `slug`,
`billing_center`, `status` y soft delete. SHALL NOT almacenar
`customer_provider_id` ni campos de tarifa en esa tabla.

#### Scenario: Pertenencia a la company de sesión
- **WHEN** un actor crea un Worksite en la company de sesión
- **THEN** la fila queda con ese `company_id` y es visible solo en el
  perímetro de esa company (R-TEN-05)

#### Scenario: Sin FK a customer_providers
- **WHEN** se inspecciona el esquema de `worksites`
- **THEN** no existe `customer_provider_id` ni columnas de
  discount/margin de ficha

### Requirement: CRUD y menú bajo Empresas
El sistema SHALL exponer CRUD Inertia de Worksites (listado ServerTable,
alta, edición) bajo `/admin/...` y un ítem de menú del módulo Empresas
colocado **inmediatamente después** de Centros de trabajo.

#### Scenario: Orden de menú
- **WHEN** un actor con permiso ve el menú Empresas
- **THEN** el ítem de Obras/CC aparece a continuación del de Centros de
  trabajo

#### Scenario: Ya no nested bajo clientes
- **WHEN** se revisan las rutas admin
- **THEN** no quedan rutas de resource nested
  `customers/{customerProvider}/worksites` como CRUD de maestro

### Requirement: Aislamiento tenant
Las operaciones sobre Worksite SHALL respetar R-TEN-05 respecto a
`company_id`.

#### Scenario: Cross-tenant
- **WHEN** un actor intenta acceder a un Worksite de otra company
- **THEN** no obtiene la fila / la operación no aplica

## MODIFIED Requirements

### Requirement: Worksite deja de ser override de pricing del CP
Cualquier spec/comportamiento que trate Worksite como hijo de
`customer_providers` con rates de tarifa SHALL quedar invalidado o
reemplazado por el maestro Company-owned; la tarifa por obra, si se
recupera, será en un change posterior.

#### Scenario: Docs / backlog pricing
- **WHEN** se actualicen docs tras este change
- **THEN** queda explícito que el CC es maestro de empresa y que la
  tarifa-por-obra del slice F2 ya no vive en `worksites`
