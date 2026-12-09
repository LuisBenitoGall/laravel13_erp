<!--
  Brief de handoff explore → 10-architecture. Se rellena SOLO con lo debatido en la
  conversación (nunca por inferencia); ante cualquier duda, preguntar antes de completar
  un campo. Protocolo completo: docs/agents/README.md § "Redactar el brief de handoff".
-->

Change: c2026-12-08-customers-providers-link
Rule: 10-architecture
Summary: Alta/vínculo de cliente y de proveedor (empresa existente o
  nueva mínima), Create en dos columnas con XOR, checkbox de vínculo
  inverso, menú Proveedores, y Edit con tab General; sin pricing en
  Create ni centros de coste en este slice.
Goals:
- Sustituir el Create actual de cliente (selector + modalidad de
  precio) por vista **dos columnas** + separador vertical:
  - **Izquierda:** seleccionar Company existente.
  - **Derecha:** alta mínima de empresa (razón social, nombre
    comercial, NIF).
  - **XOR:** si hay selección, se bloquea el formulario de alta; si
    se rellena el alta, se bloquea el selector.
  - **Sin** radios de modalidad de precio en Create.
- Tras crear/vincular con éxito → redirect a **Edit** del vínculo
  (cliente o proveedor), no al Index.
- Edit organizado en **tabs**; en este change **solo tab General**
  (campos de edición/RO se irán habilitando en changes siguientes).
- Mismo flujo para **Proveedores** (simetría de vinculación).
- Menú Empresas: **Clientes** y a continuación **Proveedores**
  (tras Centros de trabajo; respetar Centros de coste ya insertados
  tras workplaces — orden canónico: … workplaces → worksites →
  customers → providers → …). Functionality/permisos de proveedores
  → 10.
- Checkbox en Create: al crear **cliente**, “también como proveedor”
  (y al crear **proveedor**, “también como cliente”); **desmarcado**
  por defecto. Si se marca → segunda fila `customer_providers` en el
  sentido inverso (dos registros; no es lo mismo ACME→X que X→ACME).
- Filas `customer_providers`: `provider_id` = vendedor, `customer_id` =
  comprador. **Mis clientes** = `provider_id` sesión; **Mis
  proveedores** = `customer_id` sesión.
- Campos `b2b` y `b2c` (boolean) en `customer_providers` (hablan del
  **cliente** de la fila); en este circuito empresa–empresa:
  `b2b=true`, `b2c=false`.
- Empresa **nueva** desde Create: queda **tutelada** por la company de
  sesión (`tutored_by_company_id`); semántica tutelada = tutor set y
  sin cuenta SaaS propia (acordado explore). Detalle de columna /
  invariantes → 10.
- Selector de existentes: Active+Inactive, con NIF, matrices /
  tuteladas / delegaciones; **excluir** la company de sesión. NIF ya
  existente al “crear desde 0”: **bloquear**, ofrecer vincular; si
  tutelada, vía de reclamación/emancipación solo como enganche UI
  (verificación = otro change).
- Soft delete del vínculo CP (no borra Company). URIs `/admin`
  (R-URL-01).
- Docs: glosario / Admin.md / menú según haga falta.
NonGoals:
- Centros de coste / ownership R2 / tarifa-por-CC en este change.
- Modalidad de precio / rates en la pantalla Create (pricing en Edit
  = change posterior o ampliación del tab General más adelante).
- Tabs Edit más allá de General; engorde de ficha; alias/envío; etc.
- Protocolo completo de claim/emancipación (verificación).
- Motor de notificaciones in-app (requisito “avisar tutor” aparcado
  a otro change; email puede decidirlo 10 si cabe mínimo o fuera).
- Ecommerce / altas `b2c=true` reales.
- Cambiar maestro Workplace.
Skills:
- openspec-propose
- tenancy-rbac
- laravel-best-practices
- inertia-react-development
- testing-best-practices
Notes:
- Origen: retoma explore clientes/proveedores/tutela tras aparcar por
  worksites; CC aplazados otra vez a propósito.
- Create actual: `Customers/Create` + `CustomerForm` con
  `customer_options` + `pricing_mode`. Edit actual sin
  `RecordEditLayout`/tabs de producto.
- Inventario explore previo (huérfana, aviso tutor, `*` solo
  listado+ficha, no-tutor no edita identidad jurídica) **sigue
  válido** pero no todo entra en este slice: 10 incluye solo lo
  necesario para alta/vínculo + shell Edit General; el resto backlog
  explícito o requirements mínimos si bloquean el Create.
- Ownership de Worksite: código actual = company de sesión; no
  reabrir en este change.
- Misión explore: **solo brief** → `/opsx-propose` en sesión nueva.
  No implementar en este hilo.

## ADDED Requirements

### Requirement: Create cliente/proveedor en dos columnas
El sistema SHALL sustituir el Create de vínculo comercial por una
vista de dos columnas con separador vertical: izquierda selección de
Company existente; derecha alta mínima (razón social, nombre
comercial, NIF). Selección y alta SHALL ser mutuamente excluyentes
(XOR). SHALL NOT mostrar modalidad de precio en Create.

#### Scenario: Vincular existente
- **WHEN** un actor elige una Company del selector y guarda
- **THEN** se crea el vínculo `customer_providers` correspondiente
  (cliente o proveedor según la pantalla) y se redirige al Edit

#### Scenario: Alta nueva tutelada
- **WHEN** un actor rellena razón social, nombre comercial y NIF y
  guarda
- **THEN** se crea la Company tutelada por la sesión, el vínculo, y
  se redirige al Edit

#### Scenario: XOR
- **WHEN** hay Company seleccionada
- **THEN** el formulario de alta está bloqueado
- **WHEN** el actor edita el formulario de alta
- **THEN** el selector queda bloqueado / sin selección usable

### Requirement: Checkbox vínculo inverso
En Create cliente, un checkbox “también como proveedor” (y el simétrico
en Create proveedor) SHALL, si está marcado, crear además la fila CP
en sentido inverso. Default SHALL ser desmarcado. Cada fila SHALL
tener `b2b=true` y `b2c=false` en este circuito.

#### Scenario: Solo cliente
- **WHEN** se crea un cliente con el checkbox desmarcado
- **THEN** existe solo la fila provider=sesión, customer=contraparte

#### Scenario: Cliente y proveedor
- **WHEN** se crea un cliente con el checkbox marcado
- **THEN** existen dos filas (sesión→contraparte y contraparte→sesión)

### Requirement: Menú y listado Proveedores
El sistema SHALL exponer Proveedores bajo Empresas inmediatamente
después de Clientes, con Index de vínculos donde `customer_id` es la
sesión, y Create/Edit simétricos al circuito Clientes.

#### Scenario: Orden de menú
- **WHEN** un actor con permiso ve el menú Empresas
- **THEN** Proveedores aparece a continuación de Clientes

### Requirement: Edit con tab General
Tras el alta/vínculo, el Edit del cliente o proveedor SHALL usar
layout con tabs y, en este change, únicamente el tab General.

#### Scenario: Entrada post-create
- **WHEN** termina el Create con éxito
- **THEN** el actor llega al Edit del vínculo con el tab General
  visible

## MODIFIED Requirements

### Requirement: Create deja de pedir pricing
Cualquier comportamiento del Create de cliente que exija o muestre
`pricing_mode` / rates en esa pantalla SHALL quedar retirado de Create
(el pricing sigue existiendo en el modelo/ficha; su UI en Edit no es
obligatoria en este slice más allá del tab General vacío/mínimo que
fije 10).

#### Scenario: Create sin modalidad
- **WHEN** un actor abre Create cliente o proveedor
- **THEN** no ve radios de modalidad de precio
