# Spec Delta

## ADDED Requirements

### Requirement: Cambio de modalidad resetea pricing de Worksites
Al cambiar y guardar `pricing_mode` de un `CustomerProvider`, el
sistema SHALL dejar unset los valores de pricing (`discount_rates`,
`margin_rate`) de todos sus Worksites, además de limpiar los campos
del modo anterior en el propio cliente. Los documentos/pedidos ya
existentes SHALL NOT recalcularse (aún no hay pedidos; invariante).

#### Scenario: Reset worksites al cambiar discount a margin
- **WHEN** un cliente pasa de `discount` a `margin` y guarda
- **THEN** sus Worksites quedan sin overrides de pricing (unset)

#### Scenario: Reset worksites al pasar a none
- **WHEN** un cliente pasa a `none` y guarda
- **THEN** sus Worksites quedan unset respecto a tarifas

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
  `discount` (margen null); y los Worksites del cliente quedan unset

### Requirement: Roadmap e invariantes de precios documentados
Docs de Admin/Catalog (o spec) SHALL describir el roadmap Fase 1–5 y
los invariantes acordados (ficha≠documento; herencia/sustitución
cliente↔CC; pactado; cascada en pedido; snapshot de valores; sin
margen nuevo en pedido), marcando Fases 3–5 como pendientes y Fase 2
como hecha tras este change.

#### Scenario: Docs tras Fase 1
- **WHEN** se consulten las docs de precios/clientes tras el change
- **THEN** Fase 1 y Fase 2 aparecen hechas y Fase 3–5 + invariantes
  como contrato pendiente
