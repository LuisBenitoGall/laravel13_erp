<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-10-commercial-link-worksite-tariffs
Rule: 10-architecture
Summary: Segundo slice de asignación de tarifas: N tarifas por
  centro de coste **otorgadas por un provider**, con una por
  defecto; tabla que une `worksite` + `provider_id` + `tariff_id`.
  Cascada de vacío: pool CC (provider) → pool CP → PVP. Sin
  override de pedido ni márgenes.
Goals:
- Tabla de asignación (nombre explore:
  **`worksite_provider_tariffs`** / modelo
  `WorksiteProviderTariff` — 10 valida glosario): `worksite_id`,
  `provider_id`, `tariff_id`, `is_default` (≤1 true por par
  worksite×provider), Auditable, timestamps, softDeletes; unique
  worksite+provider+tarifa; **sin** copiar `discount_rate`.
- Un mismo CC puede tener pools distintos según proveedor otorgante
  (ej. ACME → tarifas A/B; PROVEX → C/D/E).
- Tarifas asignables: maestro `tariffs` Active del `provider_id`
  otorgante (misma company que posee esas tarifas).
- Cascada acordada en resolve mínimo: si el contexto trae CC y el
  pool de ese `provider_id` en ese worksite no está vacío → tarifa
  default de ese pool; si vacío → default del
  `CustomerProvider`; si tampoco → PVP.
- UI de gestión del pool CC×provider (superficie exacta: ficha
  Worksite de sesión y/o tab CC del Edit cliente — **10 decide A/B**
  con authz coherente; no inventar fuera de esas opciones).
- Documentar alineación con pool CP ya hecho
  (`customer_provider_tariffs`).
NonGoals:
- Override de tarifa en pedido/presupuesto (F5).
- Márgenes / `ProfitMargin` / asignación de márgenes.
- Pulido UI del tab Tarifas del Edit cliente (Star/Trash2 +
  ConfirmDialog) — anotado aparte en
  `…-customer-tariffs-20-correcciones.md` § Pendiente; no mezclar
  salvo que Luis lo pida en el apply.
- Productos excluidos / tipologías.
- Reabrir el modelo de dueño del maestro Worksite más allá de lo
  necesario para el pivote con `provider_id`.
Skills:
- openspec-propose
- tenancy-rbac
- (Worksite / CustomerProvider / Tariff / resolve — 10 completa)
Notes:
- Origen: `/opsx-explore` tras archive del pool CP; Luis confirma
  proseguir con CC×provider según plan.
- Ejemplo de negocio: mismo CC, provider ACME tarifas 56/873,
  provider PROVEX 25/462/987 → impone `provider_id` en la tabla.
- Espejo estructural del pivote CP (N + default; % solo en
  `tariffs`).
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Pool de tarifas por Worksite y provider
El sistema SHALL permitir asociar N tarifas del maestro `tariffs` a
un centro de coste (`Worksite`) **por** `provider_id` otorgante, con
como máximo una `is_default` por par worksite×provider, vía tabla
dedicada sin duplicar `discount_rate`. Las tarifas SHALL ser de la
company del provider otorgante y Active.

#### Scenario: Pools distintos por proveedor
- **WHEN** el provider ACME asigna dos tarifas a un CC y el provider
  PROVEX asigna tres tarifas distintas al mismo CC
- **THEN** cada provider tiene su propio pool (y su default) sobre
  ese worksite

#### Scenario: Default único por par
- **WHEN** se marcan defaults en el pool de un provider sobre un CC
- **THEN** hay como máximo una fila `is_default` true para ese
  worksite×provider

#### Scenario: Duplicado rechazado
- **WHEN** se asigna de nuevo la misma tarifa al mismo
  worksite×provider
- **THEN** la operación se rechaza

### Requirement: Cascada CC → CP → PVP
Al resolver la tarifa/descuento de ficha con Worksite opcional y
provider del vínculo, el sistema SHALL usar el default del pool
worksite×provider si el pool no está vacío; si está vacío, el
default del CustomerProvider; si tampoco, PVP. SHALL NOT implementar
override de documento en este change.

#### Scenario: CC con pool gana
- **WHEN** hay CC con tarifa default para ese provider y también
  pool en el CP
- **THEN** la ficha efectiva usa el % de la tarifa default del CC

#### Scenario: CC vacío cae a cliente
- **WHEN** el CC no tiene pool (o está vacío) para ese provider y el
  CP tiene tarifa default
- **THEN** se usa la tarifa default del CP

#### Scenario: Ambos vacíos → PVP
- **WHEN** ni CC ni CP aportan tarifa default
- **THEN** la rama de descuento de ficha equivale a PVP


## MODIFIED Requirements

<!-- 10: ResolveEffectiveCustomerPricing / StartingSalePrice;
     worksite-pricing-defaults / customer-pricing-defaults roadmap;
     Catalog.md / Admin.md. -->
