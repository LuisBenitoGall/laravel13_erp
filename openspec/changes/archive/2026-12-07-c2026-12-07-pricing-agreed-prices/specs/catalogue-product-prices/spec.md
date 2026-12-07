## MODIFIED Requirements

### Requirement: Roadmap fases de precio de venta
La documentación del cimiento de precios SHALL referenciar el roadmap
Fase 1 (defaults cliente) → 2 (Worksite/CC) → 3 (pactado persistido/lookup)
→ 4 (motor) → 5 (pedido/snapshot) y los invariantes de resolución
(ficha≠documento; unset hereda / valores sustituyen; **pactado pisa
ficha**; descuentos de pedido en cascada; sin margen nuevo en pedido;
snapshot). Tras este change, Fases 1–3 SHALL constar como hechas en el
backlog documentado (F3 = persistencia/lookup, no motor ni pedido);
Fases 4–5 pendientes. SHALL NOT implementar F4–F5 en el cimiento
ProductPrice.

#### Scenario: Backlog explícito
- **WHEN** se consulte `docs/modules/Catalog.md` tras este change
- **THEN** el backlog cita Fases 1–3 hechas (F3 como pactado
  persistido/lookup) y Fases 4–5 pendientes, con los invariantes de
  resolución incluyendo que el pactado pisa la ficha

#### Scenario: Docs Catalog
- **WHEN** se consulte `docs/modules/Catalog.md` tras el change
- **THEN** describe precios versionados (coste ref., venta base,
  histórico, moneda) y el roadmap (F1+F2+F3 hechas en el sentido
  anterior; motor y pedido = pendientes)
