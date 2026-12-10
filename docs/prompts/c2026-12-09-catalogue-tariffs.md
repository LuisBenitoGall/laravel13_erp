<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-09-catalogue-tariffs
Rule: 10-architecture
Summary: Maestro CRUD de tarifas (`tariffs` / `Tariff`) bajo Catálogo:
  nombre, descuento % sobre PVP (`discount_rate`), descripción, estado;
  menú Tarifas. Sin asignación a clientes/CC ni productos excluidos.
Goals:
- Crear entidad **Tariff** (tabla **`tariffs`**, no `rates`) con
  `BelongsToCompany`, Auditable, soft delete.
- Campos MVP guiados por v1 `tariffs`: `name`, `slug` (auto desde
  nombre), `description` nullable, **`discount_rate`** (un %; semántica
  = descuento sobre PVP), `status` Active/Inactive.
- Label UI del % = **Descuento** (no «margen»). Código del campo =
  `discount_rate` (no reutilizar el nombre ambiguo v1 `discount` sin
  documentar; 10 elige nombre de columna alineado a `discount_rate`).
- CRUD Inertia: Index `<ServerTable>` + Create + Edit bajo Module
  `products` (Catálogo); URIs R-URL-01 `/admin/...`.
- Functionality `tariffs` + permisos `tariffs.*` + ítem de menú
  **Tarifas** en Catálogo (orden razonable tras piezas de precios /
  artículos; 10 fija orden exacto).
- Actualizar glosario: Tarifa → `Tariff` / `tariffs` (retirar o
  corregir la entrada actual Tarifa → `Rate`).
- Documentar en Catalog/Admin: maestro listo; asignación a
  `customer_providers` / CC = change futuro; no mezclar con
  `ExchangeRate`.
NonGoals:
- Asignar tarifa a cliente (`tariff_companies` / FK en
  `customer_providers`).
- Asignar tarifa a centro de coste / obra (`tariff_obras`).
- Productos excluidos / % por producto (`tariff_products_excluded`).
- Maestro aparte de márgenes.
- Cambiar motor F1–F4 ni columnas actuales de rates embebidos en CP
  (salvo nota de roadmap).
- Tipologías A/B/C complejas.
Skills:
- openspec-propose
- new-module / module-playbook (Functionality + menú Catalog)
- v1-reference (tabla `tariffs`; solo lectura)
- tenancy-rbac
Notes:
- Origen: `/opsx-explore` pricing; Luis pausa aplicación a clientes y
  pide CRUD tarifas en Catálogo; naming `tariffs` (no `rates`); % =
  opción 1 descuento sobre PVP → `discount_rate` + label «Descuento».
- v1: `name`, `slug`, `description`, `company_id`, `discount`,
  `status`, soft delete; UI v1 etiquetaba el % como margen — en v2 se
  corrige a Descuento.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Maestro Tariff en Catálogo
El sistema SHALL persistir tarifas de venta en `tariffs` con
`company_id`, `name`, `slug`, `description` nullable, `discount_rate`
(porcentaje de descuento sobre PVP), `status`, auditoría y soft delete.
SHALL exponer CRUD Inertia bajo Catálogo con Functionality `tariffs` y
menú «Tarifas». URIs SHALL cumplir R-URL-01.

#### Scenario: Alta con descuento
- **WHEN** un actor autorizado crea una tarifa con nombre y descuento
  10
- **THEN** existe una fila Tariff Active de su company con
  `discount_rate` 10

#### Scenario: Menú Catálogo
- **WHEN** un actor con `tariffs.view` y capas de módulo OK abre el
  menú Catálogo
- **THEN** puede ir al Index de Tarifas

#### Scenario: Aislamiento tenant
- **WHEN** un actor intenta operar una tarifa de otra company
- **THEN** la operación no aplica (R-TEN-05)

### Requirement: Sin asignación en este change
Este capability SHALL NOT asignar tarifas a CustomerProvider ni a
Worksite ni gestionar productos excluidos.

#### Scenario: Sin pivotes de asignación
- **WHEN** se revisa el alcance del change
- **THEN** no hay UI ni rutas de tariff→cliente / tariff→CC /
  exclusiones de producto


## MODIFIED Requirements

<!-- 10: glossary Tarifa→Tariff; Catalog.md roadmap; module-map si aplica. -->
