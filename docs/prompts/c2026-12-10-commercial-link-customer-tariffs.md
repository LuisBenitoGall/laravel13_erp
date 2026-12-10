<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-10-commercial-link-customer-tariffs
Rule: 10-architecture
Summary: Primer slice de asignación de tarifas: N tarifas por
  CustomerProvider con una por defecto, tabla
  `customer_provider_tariffs`, UI solo en Edit cliente (nunca en
  Edit proveedor). Eliminar % libres de descuento en el CP; el %
  vive solo en el maestro `tariffs`.
Goals:
- Tabla **`customer_provider_tariffs`** / modelo
  `CustomerProviderTariff`: `customer_provider_id`, `tariff_id`,
  `is_default` (≤1 true por CP), Auditable (`created_by`/
  `updated_by`), timestamps, softDeletes; unique CP+tarifa;
  sin copiar `discount_rate` al pivote.
- Un CP puede tener **N** tarifas del catálogo de la company
  vendedora (`tariffs` Active del `provider_id` / sesión); una
  marcada por defecto.
- UI de gestión del pool **solo** en Edit cliente
  (`/admin/companies/customers/...`); **SHALL NOT** aparecer en
  Edit proveedor aunque la misma Company sea cliente en otro
  vínculo. Authz vía `customers.*` (10 fija detalle).
- Quitar valores libres de descuento en `customer_providers`
  (`discount_rates`): el descuento de ficha pasa a heredarse solo
  vía tarifas asignadas; `discount_rate` permanece en maestro
  `tariffs` (única fuente del %).
- Documentar jerarquía acordada (contexto, no implementar CC aún):
  pool CC (por provider) si no vacío → si no pool CP → PVP;
  override de pedido dentro del pool efectivo = futuro.
NonGoals:
- Asignación de tarifas a centros de coste
  (`worksite` × `provider_id` × `tariff_id`) — change posterior
  (forma simétrica ya explorada).
- Márgenes de beneficio / `ProfitMargin` / `margin_rate` en este
  change.
- Override de tarifa en pedido/presupuesto (F5) y rediseño completo
  del motor; 10 debe dejar el sistema usable tras quitar
  `discount_rates` (ajuste mínimo vs change motor aparte = decisión
  de 10 con A/B si hace falta).
- Productos excluidos / tipologías A/B/C.
- JSON de tarifas en la fila del CP (descartado: tabla nueva).
Skills:
- openspec-propose
- tenancy-rbac
- (commercial-link / CustomerProvider / Tariff — 10 completa)
Notes:
- Origen: `/opsx-explore` tras maestros Tariff y ProfitMargin; Luis
  pide vincular empezando por tarifas; solo Edit cliente; N +
  default; sin % libres en CP; pivote sin `discount_rate`.
- Prioridad explore: primero pivote CP; CC×provider después.
- Cascada vacía acordada: CC vacío → cliente → PVP (CC no se
  implementa aquí).
- `CommercialLinkGeneral` es compartido cliente/proveedor: el panel
  de tarifas no puede montarse a ciegas ahí.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Pool de tarifas por CustomerProvider
El sistema SHALL permitir asociar N tarifas del maestro `tariffs` a un
vínculo `CustomerProvider` (vendedor = sesión), con como máximo una
marcada `is_default`, vía tabla `customer_provider_tariffs` sin
duplicar `discount_rate`. Las tarifas asignables SHALL ser de la
company del `provider_id`. Soft delete y auditoría según patrón del
dominio.

#### Scenario: Asignar varias y default
- **WHEN** un actor autorizado en Edit cliente asocia dos tarifas y
  marca una como default
- **THEN** existen dos filas del CP y exactamente una con
  `is_default` true

#### Scenario: Sin duplicar tarifa
- **WHEN** se intenta asignar de nuevo la misma `tariff_id` al mismo
  CP
- **THEN** la operación se rechaza

#### Scenario: % solo en maestro
- **WHEN** se consulta una asignación
- **THEN** el porcentaje de descuento se obtiene de
  `tariffs.discount_rate`, no de columnas en el pivote ni de
  `discount_rates` libres en el CP

### Requirement: UI solo en Edit cliente
El sistema SHALL exponer la gestión del pool de tarifas únicamente
en la vista de edición de cliente comercial. SHALL NOT mostrar ni
aceptar mutaciones de ese pool en Edit proveedor.

#### Scenario: Visible en cliente
- **WHEN** un actor con permiso abre Edit de un cliente
- **THEN** puede gestionar las tarifas asociadas a ese CP

#### Scenario: Ausente en proveedor
- **WHEN** un actor abre Edit de un proveedor
- **THEN** no ve UI ni endpoints de asignación de tarifas de este
  capability

### Requirement: Sin descuentos libres en CustomerProvider
El sistema SHALL NOT persistir listas libres de descuento
(`discount_rates`) en `customer_providers` como fuente de pricing;
el descuento de ficha SHALL proceder solo de tarifas asignadas (o
PVP si no hay pool).

#### Scenario: Sin rates libres
- **WHEN** se revisa el modelo tras el change
- **THEN** no hay escritura de `%` de descuento sueltos en el CP
  independientes del maestro Tariff


## MODIFIED Requirements

<!-- 10: customer-pricing-defaults (discount_rates / UI ficha);
     ResolveEffectiveCustomerPricing si el mínimo lo exige;
     Catalog.md asignación Tariff→CP; glossary si aplica. -->
