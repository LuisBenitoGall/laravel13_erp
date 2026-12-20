<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-11-commercial-link-worksite-profit-margins
Rule: 10-architecture
Summary: Asignación de márgenes de beneficio a centros de coste
  (espejo de `worksite_provider_tariffs`): N + default por
  worksite×provider; cascada en modo `margin` CC→CP→PVP; en el tab
  CC del Edit cliente, un solo botón Acciones dependiente de
  `pricing_mode` (none oculto / discount→tarifas / margin→márgenes).
Goals:
- Tabla de asignación (nombre explore:
  **`worksite_provider_profit_margins`** / modelo
  `WorksiteProviderProfitMargin` — 10 valida): `worksite_id`,
  `provider_id`, `profit_margin_id`, `is_default` (≤1 true por par
  worksite×provider), Auditable, timestamps, softDeletes; unique
  worksite+provider+margen; **sin** copiar `margin_rate` (solo
  maestro `profit_margins`).
- Márgenes asignables = Active del tenant vendedor (`provider_id` =
  sesión / CurrentCompany).
- Cascada en resolve modo `margin` (espejo descuento): si hay CC y
  el pool worksite×provider no está vacío → margen default de ese
  pool; si vacío → default del pool CP (`customer_provider_profit_margins`);
  si tampoco → PVP. Modo `discount` no cambia (sigue tarifas CC→CP→PVP).
  Modo `none` → PVP (sin consumir pools).
- **UI Acciones tab CC del Edit cliente** (vínculo comercial): el
  botón tipo BadgePercent / modal de precios del CC SHALL depender
  de la modalidad del cliente (`pricing_mode` del CP):
  - `none` → **no** se muestra el botón.
  - `discount` → botón abre modal de **tarifas** CC (existente).
  - `margin` → botón abre modal de **márgenes** CC (nuevo, mismo
    patrón UI que tarifas CC: iconos + ConfirmDialog).
  Misma ranura Acciones; cambia destino y copy (tooltip / título).
- Authz / rutas alineadas al patrón worksite×provider de tarifas
  (10 fija detalle; no inventar superficie nueva fuera del modal
  desde Acciones del tab CC del cliente).
- Documentar alineación con pool CP márgenes ya hecho y con
  `worksite_provider_tariffs`.
NonGoals:
- Override en pedido/presupuesto (F5).
- Productos excluidos de tarifa/margen.
- UI o pools en Mis proveedores / Edit proveedor.
- Cambiar el radio de modalidad en General del cliente (ya hecho).
- Reabrir N+default ni el modelo worksite×provider (cerrados).
- **Edit maestro de Centros de coste** (`Worksites/Edit`): no añadir
  en este change gestión del pool de márgenes ni condicionar la
  pestaña Tarifas existente; la gestión CC×margen de este slice es
  el modal desde Acciones del tab CC del **Edit cliente**.
Skills:
- openspec-propose
- tenancy-rbac
- (Worksite / CustomerProvider / ProfitMargin / resolve /
  commercial-link — 10)
Notes:
- Origen: `/opsx-explore` tras archive de márgenes CP + radio
  modalidad; Luis: queda CC×márgenes; idea de botón Acciones
  dependiente de modalidad — explore a favor; Luis ok.
- Pool es worksite×**provider** (compartido entre clientes del
  mismo vendedor); ocultar el botón según modalidad del CP en ficha
  **no** borra el otro pool. Al cambiar modalidad, el botón cambia
  de modal; datos del pool oculto se conservan (como en CP).
- Punto Edit maestro worksite: cerrado en explore como **fuera** de
  este change (recomendación aceptada).
- Idioma: español. Ficha: `docs/agents/10-architecture.md`.
- Handoff: sesión **nueva** 10-architecture con este fichero.


## ADDED Requirements

### Requirement: Pool de márgenes por Worksite y provider
El sistema SHALL permitir asociar N márgenes del maestro
`profit_margins` a un centro de coste (`Worksite`) **por**
`provider_id` otorgante, con como máximo uno `is_default` por par
worksite×provider, vía tabla dedicada sin duplicar `margin_rate`.
Los márgenes SHALL ser de la company del provider otorgante y Active.

#### Scenario: Pools distintos por proveedor
- **WHEN** el provider ACME asigna dos márgenes a un CC y el
  provider PROVEX asigna tres márgenes distintos al mismo CC
- **THEN** cada provider tiene su propio pool (y su default) sobre
  ese worksite

#### Scenario: Default único por par
- **WHEN** se marcan defaults en el pool de un provider sobre un CC
- **THEN** hay como máximo una fila `is_default` true para ese
  worksite×provider

#### Scenario: % solo en maestro
- **WHEN** se consulta una asignación
- **THEN** el % proviene de `profit_margins.margin_rate`, no del
  pivote

### Requirement: Cascada margen CC → CP → PVP
Al resolver la ficha en modo `margin` con Worksite opcional, el
sistema SHALL usar el default del pool worksite×provider si el pool
no está vacío; si está vacío, el default del CustomerProvider; si
tampoco, PVP. SHALL NOT implementar override de documento en este
change.

#### Scenario: CC con pool gana
- **WHEN** el modo es `margin`, hay CC con margen default para ese
  provider y también pool en el CP
- **THEN** la ficha efectiva usa el % del margen default del CC

#### Scenario: CC vacío cae a cliente
- **WHEN** el modo es `margin`, el CC no tiene pool (o está vacío)
  para ese provider y el CP tiene margen default
- **THEN** se usa el margen default del CP

#### Scenario: Ambos vacíos → PVP
- **WHEN** el modo es `margin` y ni CC ni CP aportan margen default
- **THEN** la rama de margen de ficha equivale a PVP

### Requirement: Botón Acciones CC según modalidad del cliente
En el tab Centros de coste del Edit cliente, el botón de Acciones
que abre el modal de precios del CC SHALL depender de
`pricing_mode` del CustomerProvider: oculto si `none`; modal tarifas
si `discount`; modal márgenes si `margin`.

#### Scenario: Ninguno sin botón
- **WHEN** el modo del cliente es `none`
- **THEN** no se muestra el botón de precios del CC en Acciones

#### Scenario: Tarifa abre tarifas
- **WHEN** el modo del cliente es `discount`
- **THEN** el botón abre el modal de tarifas del CC

#### Scenario: Margen abre márgenes
- **WHEN** el modo del cliente es `margin`
- **THEN** el botón abre el modal de márgenes del CC


## MODIFIED Requirements

<!-- 10: ResolveEffectiveCustomerPricing (rama margin + worksite);
     worksite Acciones commercial-link; Catalog.md / Admin.md backlog
     CC×margen. -->
