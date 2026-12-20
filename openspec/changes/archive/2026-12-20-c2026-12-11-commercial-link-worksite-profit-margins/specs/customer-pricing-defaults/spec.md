# Spec Delta — customer-pricing-defaults

## MODIFIED Requirements

### Requirement: Margen de ficha desde margen default del pool
En modalidad `margin`, el sistema SHALL resolver el % de margen de
ficha con cascada: si se pasa un Worksite y existe margen default en
`worksite_provider_profit_margins` para
`(worksite, provider_id del CP)`, usar su
`profit_margins.margin_rate`; si no, el margen default de
`customer_provider_profit_margins`; si tampoco, PVP para esa rama.
SHALL NOT leer `margin_rate` libre en el CP.

#### Scenario: Default aporta margen
- **WHEN** el CP está en `margin`, no hay default en CC, tiene
  margen default de CP con `margin_rate` 25 y se resuelve la ficha
- **THEN** el `margin_rate` efectivo es 25 desde el maestro

#### Scenario: Pool márgenes vacío
- **WHEN** el modo es `margin` y no hay margen default en CC ni en
  CP
- **THEN** la rama equivale a PVP (sin % libre en el CP)

#### Scenario: Default de CC gana sobre CP
- **WHEN** el CP está en `margin`, el CC tiene margen default 30
  para ese provider y el CP tiene margen default 25
- **THEN** el `margin_rate` efectivo es 30 (fuente worksite)

### Requirement: Margen único por defecto en cliente
En modalidad `margin`, el % efectivo de ficha SHALL resolverse por
cascada CC×provider → default de
`customer_provider_profit_margins` → PVP (un default por CP en el
pool cliente; un default por worksite×provider en el pool CC).
SHALL NOT persistir un `%` libre en `customer_providers`. El CP MAY
tener N márgenes asignados; solo el default (tras cascada) alimenta
la ficha.

#### Scenario: Guardar margen
- **WHEN** se asigna o marca default un margen con `margin_rate` 25
  en modo margin (sin default CC que gane)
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
tarifas y márgenes CC→CP→PVP; pactado; snapshot/override en pedido
(backlog). Sin `discount_rates` ni `margin_rate` libres en el CP.

#### Scenario: Docs tras Fase 1
- **WHEN** se consulten las docs de precios/clientes tras el change
- **THEN** queda explícito el pool tarifas CP, el pool márgenes CP,
  los pools CC×provider tarifas y márgenes, el radio/tabs, las
  cascadas CC→CP→PVP, sin rates libres en el CP, y el roadmap vigente

#### Scenario: Docs tras asignación CP
- **WHEN** se consulten las docs de precios/clientes tras el change
- **THEN** queda explícito el pool tarifas CP, el pool márgenes CP,
  el pool CC×márgenes, y que no hay `discount_rates` ni
  `margin_rate` libres en el CP
