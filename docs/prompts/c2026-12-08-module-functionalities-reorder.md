<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-08-module-functionalities-reorder
Rule: 10-architecture
Summary: Permitir reordenar las Functionalities de cada Module vía drag &
  drop (preferible en la tabla del tab Functionalidades; si es complejo,
  modal desde CTA de acciones con cards solo-nombre), persistiendo
  `functionalities.sort` sin recargar la vista.
Goals:
- Las Functionalities de un Module se podrán reordenar por el operador
  (UI drag & drop) de forma que el orden quede reflejado en
  `functionalities.sort` y el menú lateral las muestre según ese criterio
  (ya existente: sort ASC, NULLS LAST, desempate slug).
- Preferencia de UI: drag & drop **en la propia tabla** del tab
  Functionalidades del Edit de módulo.
- Si DnD en ServerTable/Tabulator resulta complicado: **modal** accionable
  desde un CTA en la zona superior de acciones; el modal muestra **cards
  solo con el nombre** de cada Functionality, arrastrables para ordenar.
- Persistencia al soltar / confirmar orden **sin recargar la vista**
  (Inertia full reload no requerido).
NonGoals:
- (No se listaron NonGoals explícitos en el debate. No se habló de
  reordenar Modules/raíces del menú; no ampliar a eso sin preguntar.)
Skills:
- openspec-propose
- (Edit Modules / Functionalities nested; menú sort — 10 completa skills
  según ficha)
Notes:
- Origen: `/opsx-explore` tras ver Clientes/Proveedores mal colocados
  respecto a Centros de coste; hallazgo: en BD local muchos `sort` NULL
  → desempate por slug; además `RealignMenuCatalog` / seeder reescriben
  `sort` desde un mapa fijo (`FUNCTIONALITY_MAP`).
- Luis: las Functionalities dentro de cada módulo no se ordenan según el
  criterio deseado; entiende que el menú usa `functionalities.sort`; pide
  DnD para ordenarlas.
- Preferencia explícita Luis: tabla si cabe; si no, modal + CTA acciones +
  cards solo-nombre + persistencia sin reload de vista.
- Inventario explore (no decisión): `docs/standards/libraries.md` ya
  contempla `@dnd-kit/core` (LineItemsEditor / kanban). 10 decide si
  reutilizar y cómo encaja con R-FE-03 / `patchJson`.
- **Abierto para 10 / Luis (no cerrado en explore):** ¿el orden manual
  del DnD debe prevalecer frente a `RealignMenuCatalog`/seed (que hoy
  pisan `sort`), o Realign sigue siendo canónico al realinear? Sin esta
  decisión el DnD se “deshace” en el siguiente realign. Plantear A/B en
  design; no inventar en el brief.
- Contexto UI actual: `resources/js/Pages/Admin/Modules/Edit.tsx` tab
  `functionalities` + `ServerTable` nested; acciones de página ya tienen
  CTA «Nueva funcionalidad».
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero; explore no
  ejecuta propose ni código.


## ADDED Requirements

### Requirement: Reordenar Functionalities de un Module
El sistema SHALL permitir al operador con permiso adecuado reordenar las
Functionalities pertenecientes a un Module, persistiendo el orden en
`functionalities.sort`, de modo que el menú lateral respete ese orden.

#### Scenario: Persistencia sin recarga de vista
- **WHEN** el operador termina un reordenado (DnD en tabla o en el modal)
- **THEN** el nuevo orden queda guardado en BD y la UI refleja el cambio
  sin necesidad de recargar la vista completa

#### Scenario: Preferencia tabla o modal
- **WHEN** se implementa la UI de reordenado
- **THEN** se intenta DnD en la tabla del tab Functionalidades; si no es
  viable de forma razonable, se expone un CTA en la zona superior de
  acciones que abre un modal con cards (solo nombre) arrastrables


## MODIFIED Requirements

### Requirement: Ordenación de menú por sort
(Capability existente `menu-visibility` / orden por `sort`.) El criterio
de lectura del menú no cambia; este change añade **escritura/UI** del
`sort` de Functionalities por Module. 10 enlaza el delta a la capability
adecuada.

#### Scenario: Menú refleja orden editado
- **WHEN** se ha persistido un nuevo `sort` para las Functionalities de
  un Module visible
- **THEN** el submenú de ese Module muestra las hijas en el orden
  resultante (sort ASC, NULLS LAST, desempate slug)
