<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-11-28-server-table-advanced-filter-ux
Rule: 10-architecture
Summary: Polish UX del kit de filtros avanzados ya archivado
  (`c2026-11-27-server-table-advanced-filter-presets`): modal más ancho,
  dropdowns multi-select, chips «Filtrado por» + badge en el botón,
  con Products como consumidor de referencia.
Goals:
- **Modal más ancho** (acordado: `max-w-3xl` / ~90vw) porque irá creciendo
  y habrá tablas con muchos más filtros.
- **Dropdowns del modal Products en multi-select** (todos: tipo, estado,
  familia, categorías, etiquetas), no un solo valor. Reutilizar
  `Form/MultiSelect` y canal `filter` tipo `in` donde aplique (el
  TableBuilder ya soporta `in`).
- **Valores filtrados visibles en la vista** tras Aplicar, patrón de la
  referencia (img 2 / otro proyecto):
  - Badge numérico en el botón «Filtros avanzados» = nº de filtros
    avanzados activos.
  - Fila «Filtrado por:» con chips `Etiqueta: valor(es)` + × entre
    toolbar y tabla.
  - × del chip quita ese filtro y recarga sin abrir el modal.
  - Solo filtros **avanzados** en chips; header filters siguen en
    cabecera (no entran en la franja).
- Estilo: copiar la **idea** (chips + × + badge), no las pills redondas
  del otro proyecto; alinear a shadcn/ERP.
- Kit genérico (ServerTable / subcomponente del kit con mapa
  field→label que pase el Index); Products cableado otra vez como
  referencia.
- Docs `frontend.md` / catálogo si el contrato del kit cambia; tests
  que 10/30 consideren necesarios para multi-`in`, chips/dismiss y
  badge.
NonGoals:
- Reabrir o re-archivar el change
  `c2026-11-27-server-table-advanced-filter-presets` (ya archivado);
  esto es change nuevo de polish.
- Meter filtros de cabecera en la franja de chips.
- Cablear todos los Index del ERP (solo kit + Products en este change).
- Cambiar presets (tope 5, solo rellenar form, CRUD) salvo lo que
  multi-select/payload exija para seguir funcionando.
- Clonar literalmente el look pill del proyecto de referencia.
Skills:
- openspec-propose
- inertia-react-development
- laravel-best-practices
- testing-best-practices
Notes:
- Origen: `/opsx-explore` post-uso del modal en Products; Luis confirma
  las tres correcciones + decisiones A/B de explore.
- Estado actual: modal `max-w-lg`; Selects single + `eq`; sin chips ni
  badge; `MultiSelect` ya en Form kit; `TableBuilder` ya tiene `in`.
- Decisiones Luis: (1) multi en **todos** los dropdowns del modal
  Products; (2) chips solo avanzados + dismiss; (3) ancho
  `max-w-3xl` / ~90vw.
- Detalle de dónde viven chips/badge en el árbol FE (prop ServerTable
  vs subcomponente): lo cierra 10.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.


## ADDED Requirements

### Requirement: Franja «Filtrado por» y badge en toolbar
El sistema SHALL mostrar, cuando haya filtros avanzados aplicados, una
franja «Filtrado por:» con chips dismissibles entre la toolbar de
ServerTable y la tabla, y un badge numérico en el botón «Filtros
avanzados» con el número de filtros avanzados activos. Los filtros de
cabecera SHALL NOT aparecer en esa franja.

#### Scenario: Chips tras Aplicar
- **WHEN** el actor aplica uno o más filtros avanzados
- **THEN** ve chips con etiqueta y valor(es) bajo la toolbar y el botón
  muestra el contador correspondiente

#### Scenario: Dismiss de un chip
- **WHEN** el actor pulsa × en un chip
- **THEN** ese filtro avanzado deja de aplicarse, la tabla recarga y el
  chip/badge se actualizan sin abrir el modal

#### Scenario: Sin avanzados
- **WHEN** no hay filtros avanzados aplicados
- **THEN** no se muestra la franja de chips y el botón no muestra badge
  de conteo (o equivalente vacío que 10 fije)

### Requirement: Multi-select en dropdowns del modal Products
El modal de filtros avanzados de Products SHALL permitir selección
múltiple en tipo, estado, familia, categorías y etiquetas, enviando el
filtro compatible con el canal table (`in` / array según contrato que
cierre 10).

#### Scenario: Varios valores en un campo
- **WHEN** el actor elige varios valores en un dropdown del modal y
  aplica
- **THEN** el listado respeta la unión de esos valores para ese campo


## MODIFIED Requirements

### Requirement: Ancho del modal de búsqueda avanzada
El modal de filtros avanzados SHALL usar un ancho mayor al actual
`max-w-lg`, acordado como `max-w-3xl` / ~90vw (detalle exacto de clase
lo fija 10), para soportar más campos en listados futuros.

#### Scenario: Modal más ancho
- **WHEN** se abre el modal de filtros avanzados
- **THEN** ocupa un ancho de pantalla claramente mayor que el modal
  estrecho previo

### Requirement: Contrato documentado del kit (frontend.md)
La documentación del kit ServerTable / AdvancedSearch SHALL reflejar
modal más ancho, multi-select donde aplique, franja de chips y badge.

#### Scenario: Docs alineadas
- **WHEN** se consulte `frontend.md` / catálogo tras el change
- **THEN** describe ancho, multi-select, chips «Filtrado por» y badge
