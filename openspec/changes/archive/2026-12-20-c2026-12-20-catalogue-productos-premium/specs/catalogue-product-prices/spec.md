# Spec Delta — catalogue-product-prices

## ADDED Requirements

### Requirement: Secciones Premium en tab Precios
Si el producto tiene precio vigente, el tab Precios del Edit
producto SHALL incluir secciones Tarifas y Márgenes para gestionar
Productos Premium (`catalogue-premium-products`), además del
cimiento coste/PVP e histórico. Guardar precios versionados SHALL
NOT versionar el % Premium.

#### Scenario: Precios con PVP muestra maestros
- **WHEN** un actor abre Precios de un producto con versión current
- **THEN** ve coste/PVP/histórico y las secciones Tarifas y
  Márgenes

#### Scenario: Sin PVP sin secciones Premium
- **WHEN** el producto aún no tiene precio vigente
- **THEN** no se gestionan Productos Premium en ese tab

## MODIFIED Requirements

### Requirement: Tab Precios en Edit
La ficha Edit de Product SHALL exponer el tab «Precios» con el cimiento
vigente editable y el histórico en solo lectura, dentro del mismo chrome
de contenedor de ficha que Unidades (tarjeta con borde, fondo, padding,
título y ayuda). El guardado del tab SHALL crear versión según la regla
de histórico. Los importes SHALL usar input group de moneda y layout
compacto con texto numérico a la derecha. Si hay precio vigente, el
tab SHALL incluir además las secciones Tarifas y Márgenes de
Productos Premium.

#### Scenario: Abrir tab
- **WHEN** un actor autorizado abre Edit y el tab Precios
- **THEN** ve vigente (o empty state) e histórico y puede guardar si
  tiene update

#### Scenario: Chrome alineado
- **WHEN** un actor abre el tab Precios
- **THEN** ve el panel dentro del contenedor de ficha coherente con
  Unidades/General y los controles de importe compactos con moneda
