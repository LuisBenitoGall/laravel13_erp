<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-10-helptip-page-titles
Rule: 10-architecture
Summary: Extender HelpTip a títulos de vista (junto al breadcrumb
  PageBreadcrumb / cabecera tipo «Tarifas · Dashboard») con el mismo
  componente y catálogo `help_tips` que en Field, resolviendo el
  `code` automáticamente sin JSX de ayuda en cada página.
Goals:
- Mostrar HelpTip a la derecha del subtítulo del breadcrumb (p. ej.
  «Tarifas» + «Dashboard»), con margen adecuado respecto al texto.
- Reutilizar el componente HelpTip y la resolución vía `help_tips`
  (Content Help Active); icono solo si existe Help Active para ese
  code (igual que en inputs).
- Convención de ancla de página: `{functionality}.{vista}` —
  `index` | `create` | `edit` (ej. `tariffs.index`). Slug de
  functionality en código estable (inglés), no la clave i18n
  (`tarifas`).
- Gancho sin líneas de HelpTip en cada vista: derivar el code en
  `PageBreadcrumb` (montado por `AppLayout`) a partir de lo ya
  pasado en `breadcrumb` — último segmento de `optionHref` como
  scope + mapa de `suboptionKey` (`dashboard`→`index`,
  `nuevo`→`create`, `editar`→`edit`).
- Primer caso motivador: Index de Tarifas (`tariffs.index`) cuando
  exista el Content Help correspondiente.
NonGoals:
- Cambiar el comportamiento de HelpTip en Field / `FormHelpScope`
  (`{scope}.{fieldKey}`).
- Obligar HelpTip en todas las páginas: sin Content Active no se
  pinta nada.
- Reescribir páginas para insertar `<HelpTip />` a mano (salvo el
  legado `contents-admin` si 10 decide alinearlo o dejarlo).
- Inventar el texto del Help de tarifas (copy) en este brief: lo
  define el Content Help / Luis al crearlo.
Skills:
- openspec-propose
- (frontend / helptip / PageBreadcrumb — 10 completa)
Notes:
- Origen: explore `/opsx-explore` con captura Index Tarifas; Luis
  quiere el tip a la derecha de «Tarifas Dashboard» y un gancho
  análogo a inputs; propuso `tariffs.index` =
  `[funcionalidad].index`. Acuerdo: sí, y auto-resolve en
  `PageBreadcrumb`.
- Hoy: Field deriva `code` con `FormHelpScope`; Contents Index tiene
  `<HelpTip code="contents-admin" />` explícito (legado).
- Alternativa descartada como preferida: prop `helpScope` por vista
  (más explícita, pero añade línea). Preferida: derivación desde
  `optionHref` + `suboptionKey`.
- Páginas sin breadcrumb no obtienen tip automático con este gancho.
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.
- Specs/standards de referencia a valorar por 10: `helptip-fields`,
  `form-kit`, `frontend.md` (HelpTip / FormHelpScope), glossary
  ancla Help.


## ADDED Requirements

### Requirement: HelpTip en cabecera de vista vía breadcrumb
El sistema SHALL poder mostrar un HelpTip junto al subtítulo del
breadcrumb de página (derecha del texto de opción/subopción, con
margen), usando el mismo componente y catálogo que los campos de
formulario. El `code` SHALL seguir la convención
`{functionality}.{index|create|edit}` y SHALL resolverse en
`PageBreadcrumb` sin exigir JSX de HelpTip en cada vista Index/
Create/Edit. Si no existe Help Active para ese code, SHALL NOT
mostrar icono.

#### Scenario: Tip en Index Tarifas con Content Active
- **WHEN** existe un Content Help Active con code `tariffs.index` y
  un actor abre el Index de Tarifas con breadcrumb habitual
  (`optionHref` bajo `/admin/products/tariffs`, `suboptionKey`
  dashboard)
- **THEN** ve el icono HelpTip a la derecha del subtítulo del
  breadcrumb y el popover con el contenido del Help

#### Scenario: Sin Content no hay icono
- **WHEN** no existe Help Active para el code derivado de la vista
- **THEN** el breadcrumb se muestra igual que hoy, sin icono HelpTip

#### Scenario: Create y Edit usan la misma convención
- **WHEN** el actor abre Create o Edit de una functionality cuyo
  breadcrumb permite derivar scope + `create`/`edit`
- **THEN** el code resuelto es `{functionality}.create` o
  `{functionality}.edit` respectivamente


## MODIFIED Requirements

<!-- 10 valorará si conviene MODIFIED sobre helptip-fields / form-kit
     o ADDED capability de page-level HelpTip. -->
