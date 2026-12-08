# Spec Delta

## MODIFIED Requirements

### Requirement: Modalidad de precio por defecto en cliente
Cada vínculo cliente SHALL tener `pricing_mode` exactamente uno de:
`none`, `discount`, `margin`. El default al crear SHALL ser `none`.
SHALL NOT permitir descuento y margen activos a la vez.

#### Scenario: Default ninguno
- **WHEN** se crea un cliente comercial sin elegir modalidad
- **THEN** `pricing_mode` es `none`

#### Scenario: Elegir descuento
- **WHEN** un actor autorizado guarda modalidad `discount` con lista
  válida
- **THEN** el cliente queda en modo descuento

#### Scenario: Elegir margen
- **WHEN** un actor autorizado guarda modalidad `margin` con un %
  válido
- **THEN** el cliente queda en modo margen

#### Scenario: Cambio de modalidad limpia el otro valor
- **WHEN** se cambia de `discount` a `margin` (o a `none`) y se guarda
- **THEN** la lista de descuentos queda vacía; simétrico al pasar a
  `discount` (margen null)

### Requirement: Roadmap e invariantes de precios documentados
Docs de Admin/Catalog (o spec) SHALL describir el roadmap de precios y
los invariantes vigentes: ficha a nivel CustomerProvider; maestro
Worksite Company-owned **sin** rates en `worksites`; pactado; motor de
partida; snapshot en pedido (backlog). SHALL marcar la tarifa-por-obra
F2 como retirada de `worksites` y pendiente de change futuro si se
retoma.

#### Scenario: Docs tras Fase 1
- **WHEN** se consulten las docs de precios/clientes tras el change
- **THEN** queda explícito que F2-override en obra ya no aplica, que el
  CC es maestro de empresa, y el roadmap vigente (pactado/motor/pedido)

## REMOVED Requirements

### Requirement: Cambio de modalidad resetea pricing de Worksites
**Reason**: `worksites` ya no almacena overrides de pricing; no hay
nada que resetear en obras al cambiar `pricing_mode`.
**Migration**: El cambio de modalidad solo limpia campos del propio
CustomerProvider (ver requirement de modalidad modificado).
