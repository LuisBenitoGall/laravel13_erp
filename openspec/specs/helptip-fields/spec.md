## Purpose

Anclar Contents Help a campos de formulario vía icono info + code, con
convención `{helpScope}.{fieldKey}`, consumidor NIF de empresa
(`companies.nif`) y promoción reproducible del catálogo Help entre
entornos.

## Requirements

### Requirement: HelpTip anclado a campos de formulario
El sistema SHALL permitir asociar un `code` de Content Help a un campo
de formulario mostrando un icono de información a la derecha del
control; al activarlo SHALL mostrar el tip (título/excerpt) del locale.
SHALL NOT mostrar tip si el code no existe o no está Active. Aplica
solo a kind Información (Help).

#### Scenario: Tip con code Active
- **WHEN** el campo tiene helpCode de un Help Active y el actor abre el
  icono
- **THEN** ve el popover con el contenido del tip en su idioma

#### Scenario: Code ausente o Inactive
- **WHEN** el helpCode no resuelve a un Help usable
- **THEN** no se muestra icono/tip útil y la página no falla

### Requirement: Resolución automática de code HelpTip
El sistema SHALL resolver el code de ayuda de un Field como
`{helpScope}.{fieldKey}` cuando el formulario provee helpScope y el
Field tiene identidad de campo resoluble, salvo override por helpCode
explícito. SHALL mostrar el icono solo si existe Content Help Active
con ese code.

#### Scenario: Tip por convención
- **WHEN** un form tiene helpScope `companies`, el Field resuelve
  fieldKey `nif`, y existe Help Active `companies.nif`
- **THEN** el actor ve el HelpTip junto al NIF

#### Scenario: Sin Content
- **WHEN** el code derivado no tiene Help Active
- **THEN** no se muestra icono y la página no falla

#### Scenario: Override helpCode
- **WHEN** el Field declara helpCode explícito
- **THEN** se usa ese code en lugar del derivado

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

### Requirement: company-nif en Create/Edit empresa
Los formularios Create y Edit de Company SHALL mostrar el HelpTip del
NIF mediante convención `companies.nif` (helpScope + fieldKey), no
mediante un helpCode hardcodeado `company-nif`.

#### Scenario: NIF Create
- **WHEN** el actor abre Create empresa y existe Content Help
  `companies.nif` Active
- **THEN** ve el icono info junto al NIF y el tip al activarlo

#### Scenario: NIF Edit
- **WHEN** el actor abre Edit empresa con el mismo code Active
- **THEN** el tip está disponible igual que en Create

### Requirement: Migración company-nif → companies.nif
El sistema SHALL alinear el tip NIF de empresa con la convención
`companies.nif` (actualizar Content/fixture/seeder y el consumidor).

#### Scenario: NIF tras migración
- **WHEN** el actor abre Create/Edit empresa y `companies.nif` está
  Active
- **THEN** ve el tip en el campo NIF

### Requirement: Promoción de Contents Help entre entornos
El sistema SHALL proveer un fixture versionado de Help por `code`, un
seeder idempotente (upsert por code) y un comando de export desde BD
hacia ese fixture, para promover Help fijos sin copiar la base completa.
El fixture canónico del NIF SHALL usar code `companies.nif`.

#### Scenario: Seeder upsert por code
- **WHEN** se ejecuta el seeder de Help con `companies.nif` en el
  fixture
- **THEN** el Content Help queda insertado o actualizado por code sin
  borrar Help ajenos al fixture

#### Scenario: Export documentado
- **WHEN** un operador ejecuta el comando de export acordado
- **THEN** se actualiza el artefacto fixture con Help Active globales
