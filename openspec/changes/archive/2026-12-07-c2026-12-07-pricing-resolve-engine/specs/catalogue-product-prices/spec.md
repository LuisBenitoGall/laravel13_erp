## MODIFIED Requirements

### Requirement: Roadmap fases de precio de venta
La documentación del cimiento de precios SHALL referenciar el roadmap
Fase 1 → 2 → 3 → 4 (motor de partida) → 5 (pedido/snapshot) y los
invariantes (ficha≠documento; unset hereda / valores sustituyen;
pactado pisa ficha; **desglose solo proveedor / cliente ve precio
resuelto**; descuentos de pedido en cascada en F5; sin margen nuevo
en pedido; snapshot). Tras este change, Fases 1–4 SHALL constar como
hechas; Fase 5 pendiente. SHALL NOT implementar F5 en el cimiento
ProductPrice.

#### Scenario: Backlog explícito
- **WHEN** se consulte `docs/modules/Catalog.md` tras este change
- **THEN** el backlog cita Fases 1–4 hechas (F4 = motor de partida) y
  Fase 5 pendiente, con los invariantes incluyendo desglose solo
  proveedor

#### Scenario: Docs Catalog
- **WHEN** se consulte `docs/modules/Catalog.md` tras el change
- **THEN** describe precios versionados y el roadmap (F1–F4 hechas;
  pedido/snapshot = pendiente)
