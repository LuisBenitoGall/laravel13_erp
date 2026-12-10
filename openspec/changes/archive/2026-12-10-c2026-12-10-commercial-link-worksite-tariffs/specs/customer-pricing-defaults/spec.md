# Spec Delta — customer-pricing-defaults

## MODIFIED Requirements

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
