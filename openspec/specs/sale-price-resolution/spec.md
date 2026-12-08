## Purpose

Resolución calculada del precio de partida de venta (producto ×
cliente comercial × obra opcional), orquestando pactado, ficha
efectiva y PVP, sin UI ni enganche a pedidos.

## Requirements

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

### Requirement: Origen y moneda en el resultado
El resultado SHALL incluir origen de la resolución y la moneda del
PVP vigente cuando exista precio base (o null si missing_pvp).

#### Scenario: Origen pactado obra
- **WHEN** el lookup de pactado gana por obra
- **THEN** el origen refleja pactado a nivel obra

#### Scenario: Moneda del PVP
- **WHEN** hay PVP vigente con `currency_id`
- **THEN** el resultado expone ese `currency_id`

### Requirement: Desglose solo para el proveedor
El resultado MAY incluir un desglose (base, rates, margen, pactado).
Ese desglose SHALL documentarse como uso exclusivo del proveedor; el
precio visible al cliente final SHALL ser solo `resolved_price`.

#### Scenario: Contrato documentado
- **WHEN** se consultan las docs del motor tras el change
- **THEN** queda explícito que el desglose es interno/proveedor

### Requirement: Sin UI ni pedidos
Este capability SHALL NOT añadir pantallas Inertia ni mutar
documentos de pedido.

#### Scenario: Solo servicio
- **WHEN** se revisa el alcance implementado
- **THEN** no hay rutas/UI del motor ni enganche a pedidos

### Requirement: Tests de matriz F1–F4
La suite del motor SHALL cubrir al menos: pactado obra/cliente,
discount cascada, margin calculado, none→PVP y missing_pvp. SHALL NOT
exigir casos de override de rates en Worksite (F2 retirado).

#### Scenario: Suite verde
- **WHEN** se ejecutan los tests acordados del motor de partida
- **THEN** pasan en verde sin depender de discount/margin en
  `worksites`
