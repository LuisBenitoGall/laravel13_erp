<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-05-admin-units-default
Rule: 10-architecture
Summary: Exponer en Admin Configuración → Unidades la elección de la
  unidad por defecto global (`units.is_default`): CTA + modal con
  dropdown y columna en el Index con icono.
Goals:
- **CTA** a la derecha de «Nueva unidad» que abre un **modal** para
  elegir la unidad por defecto.
- En el modal: **dropdown** de Units; el actor elige **una sola** y
  envía el formulario (persistencia vía el mecanismo que fije 10;
  ya existe Action `SetDefaultUnit`).
- Opciones del dropdown: **solo Units Active**.
- Siempre debe haber **exactamente una** default (obligatoria; no
  permitir «ninguna»).
- **Columna** en la ServerTable de unidades que indique cuál es la
  default, con un **icono centrado horizontalmente** (icono concreto
  lo fija 10; p. ej. Star).
- Specs `admin-units-catalog` (quitar el “UI fuera de este change”);
  docs; Pest (≤1 true, permisos, UI).
NonGoals:
- Tab Unidades del Producto / pivote `product_unit` / MOQ.
- Cambiar la semántica del fallback preferida → `is_default`
  (`ProductSaleUnit`).
- Meter el flag como checkbox dentro del Create/Edit de unidad
  (Luis eligió CTA+modal aparte).
- Otros campos del CRUD Units.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- inertia-react-development
- testing-best-practices
Notes:
- Origen: `/opsx-explore` post oleada Catalog Product; cierre del
  aplazamiento de sale-quantities (CRUD UI del flag).
- Backend ya tiene `units.is_default`, seed slug `unidad`,
  `SetDefaultUnit`, invariante ≤1 true.
- CRUD Index Units ya existe (modales Create/Edit: name, symbol,
  status); falta mando default + columna.
- Decisiones Luis: CTA derecha de Nueva unidad; modal+dropdown+submit;
  columna con icono centrado; solo Active; siempre una obligatoria.
- Copy i18n / ruta endpoint / icono Lucide los fija 10.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.


## ADDED Requirements

### Requirement: Elegir Unit default desde Admin
El Index de Configuración → Unidades SHALL ofrecer un CTA (junto a
Nueva unidad) que abre un modal con un selector de una sola Unit
Active. Al enviar, el sistema SHALL marcar esa Unit como
`is_default=true` y desmarcar cualquier otra. SHALL exigir siempre
una Unit default (no vacío).

#### Scenario: Cambiar default
- **WHEN** un actor autorizado elige una Unit Active distinta en el
  modal y guarda
- **THEN** esa Unit queda como única `is_default=true`

#### Scenario: Solo Active en el selector
- **WHEN** se abre el modal de unidad por defecto
- **THEN** el dropdown lista únicamente Units con status Active

#### Scenario: Default obligatoria
- **WHEN** se intenta guardar sin seleccionar unidad
- **THEN** la operación se rechaza

### Requirement: Columna default en Index Unidades
El ServerTable de Units SHALL incluir una columna que indique cuál
fila es la unidad por defecto, mostrando un icono centrado
horizontalmente en esa celda (y vacío o equivalente en el resto).

#### Scenario: Ver default en listado
- **WHEN** un actor con `units.view` abre el Index
- **THEN** la fila con `is_default=true` muestra el icono de default
  centrado en su columna


## MODIFIED Requirements

### Requirement: Flag is_default único en Units
El requisito existente de flag único SHALL ampliarse: la UI Admin
para cambiar el flag **sí** forma parte de este change (CTA + modal +
columna), manteniendo invariante ≤1 true y el seed de slug `unidad`.

#### Scenario: Una sola default
- **WHEN** se marca una Unit como default
- **THEN** cualquier otra pierde `is_default` y solo esa queda true

#### Scenario: Seed unidad
- **WHEN** se aplica la migración/seed sobre datos v1
- **THEN** la Unit slug `unidad` queda con `is_default=true`

#### Scenario: UI Admin disponible
- **WHEN** un actor autorizado usa el CTA de unidad por defecto
- **THEN** puede cambiar la Unit default sin salir del Index
