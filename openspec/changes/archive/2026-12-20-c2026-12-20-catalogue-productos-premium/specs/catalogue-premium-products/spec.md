# Spec Delta — catalogue-premium-products

## Purpose

Productos Premium: porcentaje propio de un producto en una tarifa o
en un margen concretos. Sustituye el % del maestro solo para ese
producto. UI en Edit del maestro y en tab Precios; el motor de
partida usa ese % si no hay pactado.

## ADDED Requirements

### Requirement: Premium por tarifa y producto
El sistema SHALL persistir, por tarifa y producto de la misma
company, un % de descuento propio. Ese % SHALL sustituir al
descuento de la tarifa solo para ese producto. SHALL aceptar 0.
SHALL rechazar producto sin precio de venta vigente. SHALL NOT
persistir Premium si el % es igual al de la tarifa.

#### Scenario: Alta Premium en tarifa
- **WHEN** un actor autorizado añade un producto con PVP a una
  tarifa con un % distinto al de la tarifa
- **THEN** existe la fila Premium y el listado de esa tarifa la
  muestra

#### Scenario: % igual al maestro
- **WHEN** el % indicado es el mismo que el descuento de la tarifa
- **THEN** no queda fila Premium para ese par tarifa×producto

#### Scenario: Sin PVP rechazado
- **WHEN** se intenta añadir a Premium un producto sin precio
  vigente
- **THEN** la operación se rechaza

#### Scenario: % cero
- **WHEN** se guarda Premium con % 0 y la tarifa no es 0
- **THEN** la fila Premium queda con 0

### Requirement: Premium por margen y producto
El sistema SHALL persistir, por margen y producto de la misma
company, un % de margen propio, con las mismas reglas que Premium
de tarifa (sustituye el margen solo para ese producto; 0
permitido; exige PVP; % igual al maestro ⇒ sin fila).

#### Scenario: Alta Premium en margen
- **WHEN** un actor autorizado añade un producto con PVP a un
  margen con un % distinto al del margen
- **THEN** existe la fila Premium de ese margen×producto

#### Scenario: Tenant
- **WHEN** se muta Premium
- **THEN** tarifa/margen y producto pertenecen a la company de
  sesión (R-TEN-05)

### Requirement: Tabs Productos Premium en Edit tarifa y margen
El Edit de tarifa y el Edit de margen SHALL exponer tabs General y
Productos Premium. El segundo SHALL listar los Premium de ese
maestro, permitir añadir producto, cambiar % y quitar. Textos UI
SHALL usar «Productos Premium». SHALL NOT ofrecer replicar.

#### Scenario: Tab en tarifa
- **WHEN** un actor abre Edit de una tarifa
- **THEN** ve tab Productos Premium de esa tarifa y puede añadir
  un producto

#### Scenario: Tab en margen
- **WHEN** un actor abre Edit de un margen
- **THEN** ve tab Productos Premium de ese margen y puede añadir
  un producto

### Requirement: Tarifas y márgenes en tab Precios del producto
Si el producto tiene precio vigente, el tab Precios SHALL mostrar
secciones Tarifas y Márgenes con campo % por maestro. Si hay
Premium, el campo SHALL mostrar el % Premium y resaltarse en
amarillo. Guardar SHALL persistir o borrar Premium según «% igual
al maestro ⇒ sin fila».

#### Scenario: Amarillo si % distinto
- **WHEN** el producto tiene Premium en una tarifa con % distinto
  al de la tarifa
- **THEN** en Precios el campo de esa tarifa muestra el % Premium
  y está resaltado en amarillo

#### Scenario: Márgenes en Precios
- **WHEN** un actor abre Precios de un producto con PVP
- **THEN** ve también la sección Márgenes con el mismo patrón de %

### Requirement: Motor usa % Premium de la tarifa o margen efectiva
Si no hay pactado y la ficha usa una tarifa o margen, el sistema
SHALL aplicar el % Premium de esa tarifa/margen y ese producto si
existe; si no, el % del maestro. El pactado SHALL ganar. Premium
SHALL NOT forzar PVP por sí solo.

#### Scenario: Premium sustituye % de tarifa
- **WHEN** no hay pactado, la tarifa efectiva es 20% y el producto
  es Premium en esa tarifa al 10%
- **THEN** el descuento aplicado es 10%

#### Scenario: Premium sustituye % de margen
- **WHEN** no hay pactado, el margen efectivo es 25% y el producto
  es Premium en ese margen al 10%
- **THEN** el margen aplicado es 10%

#### Scenario: Premium de obra
- **WHEN** la cascada elige la tarifa de la obra y el producto es
  Premium en esa tarifa
- **THEN** se aplica el % Premium de esa tarifa

#### Scenario: Pactado gana a Premium
- **WHEN** existe pactado aplicable y el producto es Premium
- **THEN** `resolved_price` es el pactado
