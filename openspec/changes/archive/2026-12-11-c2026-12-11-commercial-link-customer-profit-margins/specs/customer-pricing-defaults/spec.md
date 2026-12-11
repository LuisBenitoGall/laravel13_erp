# Spec Delta — customer-pricing-defaults

## ADDED Requirements

### Requirement: Radio de modalidad en General y tabs condicionados
El Edit cliente SHALL exponer en tab General un radio con texto
explicativo: Ninguno / Tarifa / Margen de beneficio, persistido como
`pricing_mode` (`none` | `discount` | `margin`). SHALL mostrar u
ocultar tabs Tarifas y Márgenes según el valor. `none` SHALL
implicar PVP y ningún tab de tarifas ni márgenes. SHALL NOT mostrar
ese radio en Edit proveedor.

#### Scenario: Ninguno sin tabs pricing
- **WHEN** el modo es `none`
- **THEN** no se muestran tabs Tarifas ni Márgenes y la ficha usa
  PVP

#### Scenario: Tarifa muestra solo Tarifas
- **WHEN** el modo es `discount`
- **THEN** se muestra tab Tarifas y se oculta tab Márgenes

#### Scenario: Margen muestra solo Márgenes
- **WHEN** el modo es `margin`
- **THEN** se muestra tab Márgenes y se oculta tab Tarifas

### Requirement: Margen de ficha desde margen default del pool
En modalidad `margin`, el sistema SHALL resolver el % de margen de
ficha desde la asignación `is_default` de
`customer_provider_profit_margins` (leyendo
`profit_margins.margin_rate`). Si no hay default, SHALL tratar la
rama como PVP. SHALL NOT leer `margin_rate` libre en el CP.

#### Scenario: Default aporta margen
- **WHEN** el CP está en `margin` con margen default 25 y se
  resuelve la ficha
- **THEN** el `margin_rate` efectivo es 25 desde el maestro

#### Scenario: Pool márgenes vacío
- **WHEN** el modo es `margin` y no hay margen default
- **THEN** la rama equivale a PVP (sin % libre en el CP)

## MODIFIED Requirements

### Requirement: Modalidad de precio por defecto en cliente
Cada vínculo cliente SHALL tener `pricing_mode` exactamente uno de:
`none`, `discount`, `margin`. El default al crear SHALL ser `none`.
SHALL NOT permitir descuento y margen activos a la vez. El modo
`discount` SHALL usar el pool de tarifas; el modo `margin` SHALL
usar el pool de márgenes; el modo `none` SHALL ser PVP.

#### Scenario: Default ninguno
- **WHEN** se crea un cliente comercial sin elegir modalidad
- **THEN** `pricing_mode` es `none`

#### Scenario: Elegir descuento
- **WHEN** un actor autorizado deja el vínculo en modalidad
  `discount` con al menos una tarifa asignada (default)
- **THEN** el cliente queda en modo descuento alimentado por tarifas

#### Scenario: Elegir margen
- **WHEN** un actor autorizado guarda modalidad `margin` con al
  menos un margen asignado (default) o vía radio hacia `margin`
- **THEN** el cliente queda en modo margen alimentado por el pool
  (no por `margin_rate` libre)

#### Scenario: Cambio de modalidad limpia el otro valor
- **WHEN** se cambia de `discount` a `margin` (o a `none`) y se guarda
- **THEN** el resolve usa el pool/modo elegido; los pools ocultos
  pueden permanecer; en `none` la ficha es PVP; al quitar el último
  ítem del pool activo el mode puede volver a `none` según sync de
  tarifas o márgenes

#### Scenario: Cambio a margen ignora pool de tarifas
- **WHEN** el modo pasa a `margin`
- **THEN** el resolve usa el pool de márgenes (o PVP si vacío); el
  pool de tarifas puede permanecer pero no alimenta la ficha

#### Scenario: Vaciar pool en modo discount
- **WHEN** se elimina la última tarifa del pool y el modo era
  `discount`
- **THEN** `pricing_mode` pasa a `none`

### Requirement: Margen único por defecto en cliente
En modalidad `margin`, el % efectivo de ficha SHALL ser el
`margin_rate` del margen con `is_default` en
`customer_provider_profit_margins` (un default por CP). SHALL NOT
persistir un `%` libre en `customer_providers`. El CP MAY tener N
márgenes asignados; solo el default alimenta la ficha.

#### Scenario: Guardar margen
- **WHEN** se asigna o marca default un margen con `margin_rate` 25
  en modo margin
- **THEN** el % efectivo de ficha es ese 25 desde el maestro

#### Scenario: Margen ausente rechazado
- **WHEN** el modo es `margin` y no hay margen default válido en el
  pool
- **THEN** la ficha no aplica un % libre (equivalente PVP en rama
  margen); no se persiste `margin_rate` suelto en el CP

### Requirement: UI ficha cliente comercial
El sistema SHALL exponer listado y ficha/edición de clientes
comerciales del tenant. En Edit cliente: radio de modalidad en
General; pool de tarifas y pool de márgenes en sus tabs según modo;
sin % libres. Authz por permisos de clientes. SHALL NOT exponer
radio ni tab Márgenes en Edit proveedor.

#### Scenario: Editar modalidad
- **WHEN** un actor con permiso de update abre la ficha del cliente
- **THEN** puede cambiar el radio Ninguno/Tarifa/Margen y ver solo
  el tab de pool correspondiente (o ninguno si `none`)

#### Scenario: Gestionar descuento por tarifas
- **WHEN** un actor con update abre Edit cliente en modo `discount`
- **THEN** gestiona el pool de tarifas (no una lista libre de %)

#### Scenario: Sin permiso
- **WHEN** un actor sin update intenta mutar
- **THEN** la operación se rechaza

### Requirement: Roadmap e invariantes de precios documentados
Docs de Admin/Catalog (o spec) SHALL describir el roadmap de precios y
los invariantes vigentes: ficha a nivel CustomerProvider; pool de
tarifas N+default en CP; pool de márgenes N+default en CP; pool
CC×provider tarifas; maestro Worksite sin rates embebidos; radio
General + tabs condicionados; cascada tarifas CC→CP→PVP; asignación
márgenes a CC = futuro; pactado; snapshot/override en pedido
(backlog). Sin `discount_rates` ni `margin_rate` libres en el CP.

#### Scenario: Docs tras Fase 1
- **WHEN** se consulten las docs de precios/clientes tras el change
- **THEN** queda explícito el pool tarifas CP, el pool márgenes CP,
  el radio/tabs, la cascada tarifas CC→CP→PVP, sin rates libres en
  el CP, y el roadmap vigente

#### Scenario: Docs tras asignación CP
- **WHEN** se consulten las docs de precios/clientes tras el change
- **THEN** queda explícito el pool tarifas CP, el pool márgenes CP,
  y que no hay `discount_rates` ni `margin_rate` libres en el CP
