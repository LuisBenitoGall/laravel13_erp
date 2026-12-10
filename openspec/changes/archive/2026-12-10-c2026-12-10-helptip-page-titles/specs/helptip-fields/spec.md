# Spec Delta

## ADDED Requirements

### Requirement: HelpTip anclado a cabecera de vista
El sistema SHALL permitir asociar un Content Help a la cabecera de una
vista Index/Create/Edit mostrando el icono HelpTip a la derecha del
subtítulo del breadcrumb (con margen respecto al texto). SHALL usar el
mismo componente y catálogo que los tips de campo. SHALL NOT mostrar
icono si el code no resuelve a Help Active. Aplica solo a kind
Información (Help).

#### Scenario: Tip en Index Tarifas con Content Active
- **WHEN** existe Content Help Active con code `tariffs.index` y el
  actor abre el Index de Tarifas con breadcrumb habitual
- **THEN** ve el icono HelpTip a la derecha del subtítulo del
  breadcrumb y el popover con el tip al activarlo

#### Scenario: Sin Content no hay icono en cabecera
- **WHEN** el code de página derivado no tiene Help Active
- **THEN** el breadcrumb se muestra sin icono HelpTip y la página no
  falla

### Requirement: Convención de code HelpTip de página
El sistema SHALL anclar tips de cabecera con code
`{functionality}.{vista}` donde `vista` es uno de `index`, `create` o
`edit`, y `functionality` es un slug estable en inglés (no la clave
i18n del título). SHALL NOT usar claves de traducción como segmento
de code (p. ej. `tarifas.index`).

#### Scenario: Index usa segmento index
- **WHEN** la cabecera resuelve functionality `tariffs` y vista Index
- **THEN** el code usado es `tariffs.index`

#### Scenario: Create y Edit usan create y edit
- **WHEN** la cabecera resuelve functionality `tariffs` y vista Create
  o Edit
- **THEN** el code usado es `tariffs.create` o `tariffs.edit`
  respectivamente

### Requirement: Resolución automática de code HelpTip de página
El sistema SHALL derivar el code de cabecera en el breadcrumb de página
sin exigir JSX HelpTip en cada vista Index/Create/Edit: scope desde el
último segmento de path de `optionHref`, y segmento de vista desde
`suboptionKey` (Index/`dashboard` → `index`; Create cuando la clave
indica alta; Edit cuando indica edición). Override opcional
`helpCode` en el breadcrumb SHALL prevalecer. Sin code resoluble o
sin Help Active → sin icono.

#### Scenario: Derive Index desde optionHref y dashboard
- **WHEN** `optionHref` termina en `/tariffs` y `suboptionKey` es
  `dashboard`, y existe Help Active `tariffs.index`
- **THEN** el actor ve el HelpTip de cabecera en esa vista

#### Scenario: Derive Create con suboptionKey de alta
- **WHEN** `optionHref` termina en `/tariffs` y `suboptionKey`
  indica alta (p. ej. `tarifa_nueva`), y existe Help Active
  `tariffs.create`
- **THEN** el actor ve el HelpTip de cabecera en Create

#### Scenario: Override helpCode en breadcrumb
- **WHEN** el breadcrumb declara `helpCode` explícito
- **THEN** se usa ese code en lugar del derivado
