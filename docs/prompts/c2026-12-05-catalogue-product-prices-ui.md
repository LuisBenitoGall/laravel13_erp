<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-05-catalogue-product-prices-ui
Rule: 10-architecture
Summary: Polish del tab Precios (chrome como Unidades), input group de
  moneda (default company), `currency_id` nullable en versiones, y
  layout compacto con importes a la derecha.
Goals:
- Alinear maquetación del tab Precios al estilo de tabs General /
  Unidades (tarjeta `rounded-xl border bg-white p-6`, título + ayuda).
- Precios siempre asociados a moneda: usar la **moneda por defecto**
  de la company de sesión cuando exista.
- Inputs estilo v1: **input group** con símbolo/código de moneda en
  addon a la **derecha** del importe.
- Sin moneda default: addon **vacío** + aviso debajo del input (tono
  validación / ayuda) para setear moneda en configuración; no inventar
  € fijo.
- Persistir `currency_id` **nullable** en cada versión `product_prices`
  (al guardar: default company si hay; null si no).
- Aplicar **form-layout-polish**: importes compactos (no media página) +
  texto del número **alineado a la derecha** (skill ya actualizada en
  explore; apply debe cablearlo en `NumberInput` / panel).
- Histórico: mostrar importes con el símbolo de la moneda de esa
  versión (o vacío si `currency_id` null).
- Specs `catalogue-product-prices` (+ Form kit si 10 saca componente
  reutilizable); Pest; docs Catalog breve.
NonGoals:
- Modalidades de tarifa / `pricing_mode` / listas A/B/C.
- Forzar moneda obligatoria para poder guardar precios (Luis: aviso, no
  bloqueo declarado).
- Multi-moneda por línea de precio (selector libre); solo default
  company.
- Rediseñar Company currencies CRUD.
- Touch unrelated tabs.
Skills:
- openspec-propose
- form-layout-polish
- inertia-react-development
- laravel-best-practices
- testing-best-practices
- tenancy-rbac
Notes:
- Origen: `/opsx-explore` post Capa 0 archivada; Luis ve tab Precios
  “flotando” y sin moneda vs v1.
- Decisiones Luis: (1) sin default → addon vacío + aviso setear moneda;
  (2) guardar `currency_id` nullable; (3) skill form-layout-polish
  ampliada con `text-right` en importes (ya editada en explore; 10/20
  aplican en código).
- Hoy no existe InputGroup en `Components/Form`; 10 decide componente
  nuevo vs markup local reutilizable.
- `Company::defaultCurrency()` existe; no está en props del tab ni en
  `tenant` share — 10 elige prop Edit vs share.
- Misión explore: **solo brief** (+ skill ya tocada) → `/opsx-propose`
  en sesión nueva.


## ADDED Requirements

### Requirement: Moneda en versiones de precio
Cada versión de `product_prices` SHALL poder almacenar `currency_id`
nullable. Al crear una versión, si la company de sesión tiene moneda
por defecto, SHALL persistir ese id; si no, SHALL dejar null.

#### Scenario: Con moneda default
- **WHEN** la company tiene moneda por defecto y se guarda una versión
- **THEN** la fila queda con ese `currency_id`

#### Scenario: Sin moneda default
- **WHEN** la company no tiene moneda por defecto y se guarda
- **THEN** `currency_id` queda null

### Requirement: Input group de moneda en tab Precios
Los campos de coste de referencia y precio de venta base SHALL usar
input group con addon derecho mostrando el símbolo/código de la moneda
default de la company. Si no hay default, el addon queda vacío y
SHALL mostrarse un aviso bajo el control para configurar la moneda
(estilo mensaje de validación/ayuda). Los importes SHALL ir compactos
y con el texto numérico alineado a la derecha.

#### Scenario: Con símbolo
- **WHEN** la company tiene moneda default con símbolo o código
- **THEN** el addon derecho lo muestra junto al importe

#### Scenario: Sin moneda
- **WHEN** no hay moneda default
- **THEN** el addon está vacío y aparece el aviso de setear moneda


## MODIFIED Requirements

### Requirement: Tab Precios en Edit
El tab Precios SHALL presentar el mismo chrome de contenedor que el
resto de tabs de ficha (p. ej. Unidades: tarjeta con borde/fondo/
padding, título y ayuda), sin perder vigente + histórico ni la regla
de versiones.

#### Scenario: Chrome alineado
- **WHEN** un actor abre el tab Precios
- **THEN** ve el panel dentro del contenedor de ficha coherente con
  Unidades/General y los controles de importe compactos con moneda
