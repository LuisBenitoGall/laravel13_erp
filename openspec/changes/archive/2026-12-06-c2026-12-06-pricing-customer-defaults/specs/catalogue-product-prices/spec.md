# Spec Delta

## ADDED Requirements

### Requirement: Roadmap fases de precio de venta
La documentación del cimiento de precios SHALL referenciar el roadmap
Fase 1 (defaults cliente) → 2 (Worksite/CC) → 3 (pactado) → 4 (motor) →
5 (pedido/snapshot) y los invariantes de resolución, sin implementar
esas fases en el cimiento ProductPrice.

#### Scenario: Backlog explícito
- **WHEN** se consulte `docs/modules/Catalog.md` tras este change
- **THEN** el backlog de tarifas cita el roadmap Fase 1–5 y no solo
  un `pricing_mode` genérico sin fases

## MODIFIED Requirements

### Requirement: Tab Precios en Edit
La ficha Edit de Product SHALL exponer el tab «Precios» con el cimiento
vigente editable y el histórico en solo lectura, dentro del mismo chrome
de contenedor de ficha que Unidades (tarjeta con borde, fondo, padding,
título y ayuda). El guardado del tab SHALL crear versión según la regla
de histórico. Los importes SHALL usar input group de moneda y layout
compacto con texto numérico a la derecha.

#### Scenario: Abrir tab
- **WHEN** un actor autorizado abre Edit y el tab Precios
- **THEN** ve vigente (o empty state) e histórico y puede guardar si
  tiene update

#### Scenario: Chrome alineado
- **WHEN** un actor abre el tab Precios
- **THEN** ve el panel dentro del contenedor de ficha coherente con
  Unidades/General y los controles de importe compactos con moneda

#### Scenario: Docs Catalog
- **WHEN** se consulte `docs/modules/Catalog.md` tras el change
- **THEN** describe precios versionados (coste ref., venta base,
  histórico, moneda) y el roadmap de modalidades/fases (defaults
  cliente = Fase 1; CC, pactado, motor, pedido = pendientes)
