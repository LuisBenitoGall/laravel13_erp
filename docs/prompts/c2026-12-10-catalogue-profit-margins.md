<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-10-catalogue-profit-margins
Rule: 10-architecture
Summary: Maestro CRUD de márgenes de beneficio bajo Catálogo, espejo
  estructural del maestro Tarifas: nombre, % margen, descripción,
  estado; menú «Márgenes de beneficio». Solo el maestro; sin
  asignación ni cambios de pricing F1–F4.
Goals:
- Crear entidad espejo de `Tariff` / `tariffs` para márgenes de
  beneficio: `BelongsToCompany`, Auditable, soft delete; campos MVP
  `name`, `slug` (auto), `description` nullable, **`margin_rate`**
  (un %), `status` Active/Inactive.
- Label UI del menú/listado = **Márgenes de beneficio**; label del %
  alineado a margen de beneficio (no «Descuento»).
- CRUD Inertia: Index `<ServerTable>` + Create + Edit bajo Module
  `products` (Catálogo); URIs R-URL-01 `/admin/...`.
- Functionality + permisos + ítem de menú **Márgenes de beneficio**
  en Catálogo (orden razonable tras **Tarifas**; 10 fija orden y
  slugs exactos).
- Naming inglés estable: explore inclinó `ProfitMargin` /
  `profit_margins` (Functionality slug a decidir por 10); validar /
  añadir glosario.
- Documentar en Catalog: maestro listo; asignación a CP/CC = futuro;
  no mezclar con margen calculado de pedido ni con `Tariff`.
NonGoals:
- Asignar margen a cliente (`CustomerProvider`) o centro de coste /
  Worksite.
- Sustituir o tocar `margin_rate` / `pricing_mode` / `discount_rates`
  embebidos en CP.
- Cambiar motor F1–F4 (`ResolveStartingSalePrice`, etc.).
- Productos excluidos / tipologías.
- Cualquier cosa que no sea el maestro CRUD + menú/permisos/docs
  mínimos (Luis: «sólo el maestro de márgenes, nada más»).
Skills:
- openspec-propose
- new-module / module-playbook (Functionality + menú Catalog)
- v1-reference (contexto: v1 solo tenía `tariffs` mal etiquetado;
  no hay tabla v1 de márgenes)
- tenancy-rbac
Notes:
- Origen: `/opsx-explore` tras CRUD tarifas; Luis pide lo mismo para
  márgenes; confirma alcance = **solo maestro**.
- Tarifas ya separó semántica descuento (`discount_rate`); este
  change completa el espejo margen. NonGoal del change
  `catalogue-tariffs` era precisamente «maestro aparte de márgenes».
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Maestro de márgenes de beneficio en Catálogo
El sistema SHALL persistir un maestro de márgenes de beneficio por
Company (espejo de Tarifas) con nombre, slug, descripción nullable,
porcentaje de margen (`margin_rate`), status, auditoría y soft delete.
SHALL exponer CRUD Inertia bajo Catálogo con Functionality y menú
«Márgenes de beneficio». URIs SHALL cumplir R-URL-01.

#### Scenario: Alta con margen
- **WHEN** un actor autorizado crea un margen de beneficio con nombre
  y porcentaje 25
- **THEN** existe una fila Active de su company con `margin_rate` 25

#### Scenario: Menú Catálogo
- **WHEN** un actor con permiso de vista de esa Functionality y capas
  de módulo OK abre el menú Catálogo
- **THEN** puede ir al Index de Márgenes de beneficio

#### Scenario: Aislamiento tenant
- **WHEN** un actor intenta operar un margen de otra company
- **THEN** la operación no aplica (R-TEN-05)

### Requirement: Solo maestro en este change
Este capability SHALL NOT asignar márgenes a CustomerProvider ni a
Worksite, ni modificar rates/modalidad de ficha ni el motor de
pricing.

#### Scenario: Sin pivotes ni bridge pricing
- **WHEN** se revisa el alcance del change
- **THEN** no hay UI ni rutas de asignación a cliente/CC ni cambios
  en F1–F4


## MODIFIED Requirements

<!-- 10: glossary + Catalog.md entidades/roadmap; module-map si aplica. -->
