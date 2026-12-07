# Spec Delta

## MODIFIED Requirements

### Requirement: Roadmap fases de precio de venta
La documentación del cimiento de precios SHALL referenciar el roadmap
Fase 1 (defaults cliente) → 2 (Worksite/CC) → 3 (pactado) → 4 (motor) →
5 (pedido/snapshot) y los invariantes de resolución, sin implementar
Fases 3–5 en el cimiento ProductPrice. Tras este change, Fase 1 y
Fase 2 SHALL constar como hechas en el backlog documentado.

#### Scenario: Backlog explícito
- **WHEN** se consulte `docs/modules/Catalog.md` tras este change
- **THEN** el backlog cita Fase 1 y Fase 2 hechas y Fases 3–5
  pendientes, con los invariantes de resolución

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
  histórico, moneda) y el roadmap (Fase 1 cliente + Fase 2 Worksite
  hechas; pactado, motor, pedido = pendientes)
