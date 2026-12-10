# Spec Delta — customer-pricing-defaults

## ADDED Requirements

### Requirement: Descuento de ficha desde tarifa default
En modalidad `discount`, el sistema SHALL resolver los porcentajes de
descuento de ficha desde la tarifa con `is_default` del pool
`customer_provider_tariffs` (leyendo `tariffs.discount_rate`). Si no
hay tarifa default (pool vacío), SHALL tratar la ficha como PVP para
esa rama (sin rates libres). SHALL NOT leer `discount_rates` en el CP.

#### Scenario: Default aporta un %
- **WHEN** el CP está en `discount`, tiene tarifa default con
  `discount_rate` 10 y se resuelve la ficha efectiva
- **THEN** los rates efectivos reflejan ese 10 desde el maestro

#### Scenario: Pool vacío
- **WHEN** el modo es `discount` y el CP no tiene tarifa default
- **THEN** no se aplican % libres y la rama equivale a PVP para
  descuento de ficha

## MODIFIED Requirements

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
los invariantes vigentes: ficha a nivel CustomerProvider; **pool de
tarifas N+default en CP** (este change); maestro Worksite sin rates
embebidos; asignación CC×provider×tarifa = futuro; pactado; motor de
partida (descuento de ficha desde tarifa default); snapshot/override
en pedido (backlog). SHALL marcar la tarifa-por-obra F2 embebida en
`worksites` como retirada y la asignación CC como change futuro.

#### Scenario: Docs tras Fase 1
- **WHEN** se consulten las docs de precios/clientes tras el change
- **THEN** queda explícito el pool CP, la cascada futura CC→CP→PVP,
  que no hay `discount_rates` libres en el CP, y el roadmap vigente
  (pactado/motor/pedido)

#### Scenario: Docs tras asignación CP
- **WHEN** se consulten las docs de precios/clientes tras el change
- **THEN** queda explícito el pool CP, la cascada futura CC→CP→PVP,
  y que no hay `discount_rates` libres en el CP
