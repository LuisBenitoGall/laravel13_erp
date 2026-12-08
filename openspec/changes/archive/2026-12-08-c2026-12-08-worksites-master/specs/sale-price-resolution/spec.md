# Spec Delta

## MODIFIED Requirements

### Requirement: Resolver precio de partida calculado
El sistema SHALL exponer el servicio de dominio
`ResolveStartingSalePrice` que, dados Product, CustomerProvider y
Worksite opcional, calcule el precio de partida según: pactado →
ficha efectiva del CustomerProvider → PVP, y devuelva un resultado
estructurado con importe (decimal venta, 3 decimales) o null. La ficha
efectiva SHALL NOT aplicar overrides de rates leídos desde Worksite.

#### Scenario: Pactado gana
- **WHEN** existe pactado aplicable para ese producto/cliente/obra
- **THEN** `resolved_price` es el importe pactado y no se aplican
  descuentos ni margen de ficha

#### Scenario: Ficha discount en cascada
- **WHEN** no hay pactado, el CustomerProvider está en `discount` con
  lista de % y hay PVP vigente
- **THEN** el servicio aplica cada % en cascada sobre el PVP y
  `resolved_price` es el neto redondeado a 3 decimales

#### Scenario: Ficha margin calcula
- **WHEN** no hay pactado, el CustomerProvider está en `margin` con %
  y hay PVP
- **THEN** `resolved_price` = PVP × (1 + margen/100) redondeado a 3
  decimales

#### Scenario: Ficha none
- **WHEN** no hay pactado y el CustomerProvider está en `none` y hay
  PVP
- **THEN** `resolved_price` es el PVP vigente

#### Scenario: Producto sin PVP
- **WHEN** el producto no tiene `ProductPrice` vigente
- **THEN** `resolved_price` es null y el resultado indica aviso
  `missing_pvp` (sin lanzar excepción obligatoria)

#### Scenario: Worksite no altera rates de ficha
- **WHEN** se resuelve con un Worksite y el CustomerProvider tiene
  rates de ficha
- **THEN** esos rates de CP se usan igual que sin Worksite (salvo
  efecto del lookup de pactado por obra)

### Requirement: Tests de matriz F1–F4
La suite del motor SHALL cubrir al menos: pactado obra/cliente,
discount cascada, margin calculado, none→PVP y missing_pvp. SHALL NOT
exigir casos de override de rates en Worksite (F2 retirado).

#### Scenario: Suite verde
- **WHEN** se ejecutan los tests acordados del motor de partida
- **THEN** pasan en verde sin depender de discount/margin en
  `worksites`
