## Purpose

Modalidad y valores por defecto de precio de venta en la ficha
comercial del cliente (Fase 1 del motor de tarifas), sin centros de
coste ni resolución en pedidos.

## Requirements

### Requirement: Vínculo comercial cliente del tenant
El sistema SHALL persistir un vínculo `CustomerProvider` por tenant
vendedor (`provider_id`) hacia una Company en rol cliente
(`customer_id`), con como máximo una fila por par
`(provider_id, customer_id)` entre no eliminados. El aislamiento del
listado **Clientes** SHALL filtrar por `provider_id` (ancla
BelongsToCompany con columna `provider_id`). El listado **Proveedores**
SHALL filtrar por `customer_id` = sesión (fuera del scope de “mis
ventas”).

#### Scenario: Alta vínculo
- **WHEN** un actor autorizado crea un cliente comercial eligiendo una
  Company distinta de la de sesión
- **THEN** existe una fila con `provider_id` = company de sesión y ese
  `customer_id`

#### Scenario: Duplicado rechazado
- **WHEN** se intenta crear el mismo par provider–customer otra vez
- **THEN** la operación se rechaza

#### Scenario: Tenant
- **WHEN** se lista o edita clientes comerciales
- **THEN** solo se ven filas del `provider_id` de sesión

#### Scenario: Tenant proveedores
- **WHEN** se lista proveedores comerciales
- **THEN** solo se ven filas del `customer_id` de sesión

### Requirement: Create cliente en dos columnas sin pricing UI
El Create de cliente SHALL ofrecer dos columnas con separador
vertical: selección de Company existente e alta mínima (razón social,
nombre comercial, NIF), mutuamente excluyentes (XOR). SHALL NOT
mostrar modalidad de precio ni rates en Create. El alta de fila SHALL
persistir `pricing_mode` default `none` y `b2b=true`/`b2c=false`.

#### Scenario: Vincular existente
- **WHEN** un actor elige una Company del selector y guarda
- **THEN** se crea el vínculo cliente y se redirige al Edit

#### Scenario: Alta nueva
- **WHEN** un actor rellena el alta mínima y guarda
- **THEN** se crea Company tutelada, vínculo cliente, y redirect Edit

#### Scenario: XOR
- **WHEN** hay Company seleccionada
- **THEN** el formulario de alta está bloqueado
- **WHEN** el actor edita el alta
- **THEN** el selector no es usable en paralelo

#### Scenario: Create sin modalidad
- **WHEN** un actor abre Create cliente
- **THEN** no ve radios de modalidad de precio

### Requirement: Checkbox también como proveedor
En Create cliente, un checkbox desmarcado por defecto SHALL, si se
marca, crear además la fila CP inversa (sesión como customer).

#### Scenario: Solo cliente
- **WHEN** checkbox desmarcado
- **THEN** solo existe provider=sesión, customer=contraparte

#### Scenario: Dual
- **WHEN** checkbox marcado
- **THEN** existen ambas filas de sentido

### Requirement: Edit cliente con tab General
El Edit de cliente SHALL usar layout con tabs. SHALL incluir el tab
General (sin exigir UI de pricing en ese tab) y el tab Usuarios (véase
capability `commercial-link-users`).

#### Scenario: Post-create
- **WHEN** Create cliente termina OK
- **THEN** el actor ve Edit con tab General

#### Scenario: Tab Usuarios disponible
- **WHEN** el actor abre Edit de un vínculo cliente
- **THEN** puede seleccionar el tab Usuarios

### Requirement: Tab Centros de trabajo en Edit cliente
El Edit de cliente SHALL incluir el tab Centros de trabajo (véase
`commercial-link-workplaces`).

#### Scenario: Tab disponible
- **WHEN** el actor abre Edit de un vínculo cliente
- **THEN** puede seleccionar el tab Centros de trabajo

### Requirement: Tab Centros de coste en Edit cliente
El Edit de cliente SHALL incluir el tab Centros de coste (véase
`commercial-link-worksites`).

#### Scenario: Tab disponible
- **WHEN** el actor abre Edit de un vínculo cliente
- **THEN** puede seleccionar el tab Centros de coste

### Requirement: Códigos en Edit cliente (tab General)
El Edit de cliente (sesión = `provider_id` de la fila) SHALL permitir
gestionar **solo** el lado customer_* en el tab General según
`commercial-link-codes` (selector de patrón XOR legacy; código emitido
RO con reset). SHALL NOT tener tab «Códigos» ni exponer/editar el lado
provider_*. Authz: `customers.update`.

#### Scenario: Emisión lado propio
- **WHEN** el actor elige un patrón Active de cliente y el lado customer
  está vacío
- **THEN** al guardar se asignan `customer_code` y
  `customer_numbering_pattern_id`

#### Scenario: Sin código de proveedor en ficha cliente
- **WHEN** el actor abre Edit cliente
- **THEN** no se muestra ni se acepta mutación del lado provider_*

### Requirement: Flags b2b y b2c en el vínculo
Cada fila `customer_providers` SHALL persistir booleanos `b2b` y
`b2c` referidos al cliente de la fila. En altas de este circuito
empresa–empresa SHALL quedar `b2b=true` y `b2c=false`.

#### Scenario: Defaults circuito B2B
- **WHEN** se crea un vínculo desde Create cliente o proveedor
- **THEN** la fila tiene b2b true y b2c false

### Requirement: Excepción de ancla tenant en CustomerProvider
En `customer_providers`, el perímetro de tenant SHALL anclarse en
`provider_id` (Company vendedora / sesión al gestionar el vínculo), no
en una columna `company_id`. Ambas `provider_id` y `customer_id` SHALL
ser FK a `companies`.

#### Scenario: Aislamiento por provider
- **WHEN** la company de sesión es A
- **THEN** solo se listan/mutan filas con `provider_id` = A

#### Scenario: Vínculo bilateral
- **WHEN** existen filas (provider=ACME, customer=TRUFAX) y
  (provider=TRUFAX, customer=ACME)
- **THEN** cada sesión ve y edita solo su fila como provider

### Requirement: Modalidad de precio por defecto en cliente
Cada vínculo cliente SHALL tener `pricing_mode` exactamente uno de:
`none`, `discount`, `margin`. El default al crear SHALL ser `none`.
SHALL NOT permitir descuento y margen activos a la vez. El modo
`discount` SHALL significar uso del pool de tarifas asignadas (no
lista libre de %).

#### Scenario: Default ninguno
- **WHEN** se crea un cliente comercial sin elegir modalidad
- **THEN** `pricing_mode` es `none`

#### Scenario: Elegir descuento
- **WHEN** un actor autorizado deja el vínculo en modalidad
  `discount` con al menos una tarifa asignada (default)
- **THEN** el cliente queda en modo descuento alimentado por tarifas

#### Scenario: Elegir margen
- **WHEN** un actor autorizado guarda modalidad `margin` con un %
  válido
- **THEN** el cliente queda en modo margen

#### Scenario: Cambio de modalidad limpia el otro valor
- **WHEN** se cambia de `discount` a `margin` (o a `none`) y se guarda
- **THEN** en `margin` se exige margen válido y el resolve usa margen
  (el pool de tarifas puede permanecer pero no alimenta la ficha); en
  `none` se limpia margen; al quitar la última tarifa del pool si el
  modo era `discount`, `pricing_mode` pasa a `none`

#### Scenario: Cambio a margen ignora pool de tarifas
- **WHEN** el modo pasa a `margin` con % válido
- **THEN** el resolve usa margen; el pool de tarifas puede
  permanecer pero no alimenta la ficha en ese modo

#### Scenario: Vaciar pool en modo discount
- **WHEN** se elimina la última tarifa del pool y el modo era
  `discount`
- **THEN** `pricing_mode` pasa a `none`

### Requirement: Lista de descuentos por defecto en cliente
El sistema SHALL NOT persistir una lista libre de porcentajes
`discount_rates` en `customer_providers`. En modalidad `discount`,
los % SHALL proceder exclusivamente del maestro `tariffs` vía
asignaciones `customer_provider_tariffs` (tarifa default).

#### Scenario: Varios descuentos
- **WHEN** se asignan varias tarifas al CP con una default
- **THEN** el pool queda con esas tarifas y un solo default; el %
  efectivo de ficha es el `discount_rate` de la default (no una lista
  libre en el CP)

#### Scenario: Lista vacía rechazada
- **WHEN** el modo es `discount` y no hay tarifa default en el pool
- **THEN** la ficha no aplica % libres (equivalente PVP en rama
  descuento); no se persiste lista vacía de `discount_rates` en el CP

#### Scenario: Sin columna libre
- **WHEN** se inspecciona el esquema/modelo tras el change
- **THEN** no existe escritura de `discount_rates` como fuente de
  pricing en el CP

#### Scenario: Descuento vía tarifa
- **WHEN** el modo es `discount` y existe tarifa default
- **THEN** el % efectivo es el `discount_rate` de esa tarifa

### Requirement: Descuento de ficha desde tarifa default
En modalidad `discount`, el sistema SHALL resolver los porcentajes de
descuento de ficha con cascada: si se pasa un Worksite y existe tarifa
default en `worksite_provider_tariffs` para
`(worksite, provider_id del CP)`, usar su `tariffs.discount_rate`; si
no, la tarifa default de `customer_provider_tariffs`; si tampoco, PVP
para esa rama. SHALL NOT leer `discount_rates` en el CP.

#### Scenario: Default aporta un %
- **WHEN** el CP está en `discount`, no hay default en CC, tiene
  tarifa default de CP con `discount_rate` 10 y se resuelve la ficha
- **THEN** los rates efectivos reflejan ese 10 desde el maestro

#### Scenario: Pool vacío
- **WHEN** el modo es `discount` y no hay tarifa default en CC ni en
  CP
- **THEN** no se aplican % libres y la rama equivale a PVP para
  descuento de ficha

#### Scenario: Default de CC gana sobre CP
- **WHEN** el CP está en `discount`, el CC tiene tarifa default 15
  para ese provider y el CP tiene tarifa default 10
- **THEN** los rates efectivos reflejan 15 (fuente worksite)

### Requirement: Margen único por defecto en cliente
En modalidad `margin`, el cliente SHALL persistir exactamente un
porcentaje de margen en `[0, 100]`. SHALL NOT usar lista de márgenes.

#### Scenario: Guardar margen
- **WHEN** se guarda margen 25 en modo margin
- **THEN** queda persistido ese único valor

#### Scenario: Margen ausente rechazado
- **WHEN** el modo es `margin` y no hay margen válido
- **THEN** la operación se rechaza

### Requirement: UI ficha cliente comercial
El sistema SHALL exponer listado y ficha/edición de clientes
comerciales del tenant. La gestión de descuentos de ficha vía tarifas
SHALL ser el panel/rutas de `commercial-link-customer-tariffs` en Edit
cliente (no lista libre de %). Authz por permisos de clientes.

#### Scenario: Editar modalidad
- **WHEN** un actor con permiso de update abre la ficha del cliente
- **THEN** puede gestionar el modo de pricing vigente (incl. pool de
  tarifas para descuento) según las reglas del change, sin % libres

#### Scenario: Gestionar descuento por tarifas
- **WHEN** un actor con update abre Edit cliente
- **THEN** gestiona el pool de tarifas (no una lista libre de %)

#### Scenario: Sin permiso
- **WHEN** un actor sin update intenta mutar
- **THEN** la operación se rechaza

### Requirement: Roadmap e invariantes de precios documentados
Docs de Admin/Catalog (o spec) SHALL describir el roadmap de precios y
los invariantes vigentes: ficha a nivel CustomerProvider; pool de
tarifas N+default en CP; **pool CC×provider**
(`worksite_provider_tariffs`); maestro Worksite sin rates embebidos;
cascada CC→CP→PVP en resolve; pactado; snapshot/override en pedido
(backlog). SHALL marcar la tarifa-por-obra F2 embebida en `worksites`
como retirada (sustituida por el pivote).

#### Scenario: Docs tras Fase 1
- **WHEN** se consulten las docs de precios/clientes tras el change
- **THEN** queda explícito el pool CP, el pool CC×provider, la
  cascada CC→CP→PVP, que no hay `discount_rates` libres en el CP, y
  el roadmap vigente (pactado/motor/pedido)

#### Scenario: Docs tras asignación CP
- **WHEN** se consulten las docs de precios/clientes tras el change
- **THEN** queda explícito el pool CP, el pool CC×provider, la
  cascada CC→CP→PVP, y que no hay `discount_rates` libres en el CP
