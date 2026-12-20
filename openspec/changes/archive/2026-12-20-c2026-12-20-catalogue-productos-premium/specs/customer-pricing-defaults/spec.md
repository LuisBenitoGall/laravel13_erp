# Spec Delta — customer-pricing-defaults

## MODIFIED Requirements

### Requirement: Lista de descuentos por defecto en cliente
El sistema SHALL NOT persistir una lista libre de porcentajes
`discount_rates` en `customer_providers`. En modalidad `discount`,
los % SHALL proceder exclusivamente del maestro `tariffs` vía
asignaciones `customer_provider_tariffs` (tarifa default), salvo
Producto Premium de esa tarifa×producto.

#### Scenario: Varios descuentos
- **WHEN** se asignan varias tarifas al CP con una default
- **THEN** el pool queda con esas tarifas y un solo default; el %
  efectivo de ficha es el `discount_rate` de la default (no una lista
  libre en el CP), salvo Premium de esa tarifa sobre el producto
  resuelto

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
- **THEN** el % efectivo es el `discount_rate` de esa tarifa, salvo
  Premium de esa tarifa×producto

### Requirement: Descuento de ficha desde tarifa default
En modalidad `discount`, el sistema SHALL resolver los porcentajes de
descuento de ficha con cascada: si se pasa un Worksite y existe tarifa
default en `worksite_provider_tariffs` para
`(worksite, provider_id del CP)`, elegir esa tarifa; si no, la tarifa
default de `customer_provider_tariffs`; si tampoco, PVP para esa
rama. El % aplicado al producto SHALL ser el Premium de esa
tarifa×producto si existe; si no, `tariffs.discount_rate`. SHALL
NOT leer `discount_rates` en el CP.

#### Scenario: Default aporta un %
- **WHEN** el CP está en `discount`, no hay default en CC, tiene
  tarifa default de CP con `discount_rate` 10, el producto no es
  Premium en esa tarifa y se resuelve la ficha
- **THEN** los rates efectivos reflejan ese 10 desde el maestro

#### Scenario: Pool vacío
- **WHEN** el modo es `discount` y no hay tarifa default en CC ni en
  CP
- **THEN** no se aplican % libres y la rama equivale a PVP para
  descuento de ficha

#### Scenario: Default de CC gana sobre CP
- **WHEN** el CP está en `discount`, el CC tiene tarifa default 15
  para ese provider y el CP tiene tarifa default 10
- **THEN** los rates efectivos reflejan 15 (fuente worksite) salvo
  Premium de esa tarifa de CC sobre el producto

### Requirement: Margen de ficha desde margen default del pool
En modalidad `margin`, el sistema SHALL resolver el % de margen de
ficha con cascada: si se pasa un Worksite y existe margen default en
`worksite_provider_profit_margins` para
`(worksite, provider_id del CP)`, elegir ese margen; si no, el
margen default de `customer_provider_profit_margins`; si tampoco,
PVP para esa rama. El % aplicado al producto SHALL ser el Premium
de ese margen×producto si existe; si no,
`profit_margins.margin_rate`. SHALL NOT leer `margin_rate` libre
en el CP.

#### Scenario: Default aporta margen
- **WHEN** el CP está en `margin`, no hay default en CC, tiene
  margen default de CP con `margin_rate` 25, el producto no es
  Premium y se resuelve la ficha
- **THEN** el `margin_rate` efectivo es 25 desde el maestro

#### Scenario: Pool márgenes vacío
- **WHEN** el modo es `margin` y no hay margen default en CC ni en
  CP
- **THEN** la rama equivale a PVP (sin % libre en el CP)

#### Scenario: Default de CC gana sobre CP
- **WHEN** el CP está en `margin`, el CC tiene margen default 30
  para ese provider y el CP tiene margen default 25
- **THEN** el `margin_rate` efectivo es 30 (fuente worksite) salvo
  Premium de ese margen de CC sobre el producto

### Requirement: Margen único por defecto en cliente
En modalidad `margin`, el % efectivo de ficha SHALL resolverse por
cascada CC×provider → default de
`customer_provider_profit_margins` → PVP (un default por CP en el
pool cliente; un default por worksite×provider en el pool CC).
SHALL NOT persistir un `%` libre en `customer_providers`. El CP MAY
tener N márgenes asignados; solo el default (tras cascada) alimenta
la ficha. El % aplicado a un producto MAY ser el Premium de ese
margen×producto.

#### Scenario: Guardar margen
- **WHEN** se asigna o marca default un margen con `margin_rate` 25
  en modo margin (sin default CC que gane) y el producto no es
  Premium en ese margen
- **THEN** el % efectivo de ficha es ese 25 desde el maestro

#### Scenario: Margen ausente rechazado
- **WHEN** el modo es `margin` y no hay margen default válido en CC
  ni en el pool CP
- **THEN** la ficha no aplica un % libre (equivalente PVP en rama
  margen); no se persiste `margin_rate` suelto en el CP

### Requirement: Roadmap e invariantes de precios documentados
Docs de Admin/Catalog (o spec) SHALL describir el roadmap de precios y
los invariantes vigentes: ficha a nivel CustomerProvider; pool de
tarifas N+default en CP; pool de márgenes N+default en CP; pool
CC×provider tarifas; **pool CC×provider márgenes**; maestro Worksite
sin rates embebidos; radio General + tabs condicionados; cascada
tarifas y márgenes CC→CP→PVP; Productos Premium por tarifa×producto
y margen×producto (sustituyen el % del maestro efectivo; pactado
gana); pactado; snapshot/override en pedido (backlog). Sin
`discount_rates` ni `margin_rate` libres en el CP.

#### Scenario: Docs tras Fase 1
- **WHEN** se consulten las docs de precios/clientes tras el change
- **THEN** queda explícito el pool tarifas CP, el pool márgenes CP,
  los pools CC×provider tarifas y márgenes, el radio/tabs, las
  cascadas CC→CP→PVP, Productos Premium, sin rates libres en el
  CP, y el roadmap vigente

#### Scenario: Docs tras asignación CP
- **WHEN** se consulten las docs de precios/clientes tras el change
- **THEN** queda explícito el pool tarifas CP, el pool márgenes CP,
  el pool CC×márgenes, Productos Premium, y que no hay
  `discount_rates` ni `margin_rate` libres en el CP
