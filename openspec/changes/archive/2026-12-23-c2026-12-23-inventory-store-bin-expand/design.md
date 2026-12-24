# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2026-12-23-inventory-store-bin-expand.md`.
Generar ya existe: `GenerateStoreBins`, expander, tope
2000, preview, aborto si hay choque. Página de huecos con
CTA Añadir y Generar.

E2E §4: **N/A**.

Boost MCP no disponible: se reutilizan expander, Policy y
página de huecos.

## Goals / Non-Goals

**Goals:**

- CTA Ampliar + diálogo de rangos.
- Preview nuevos vs existentes.
- Saltar ocupados; crear libres Active.
- Cero nuevos = error.
- Tope 2000 sobre la expansión.

**Non-Goals:**

- Cambiar Generar.
- Borrar; apagar mapa; stock; canvas.

## Decisions

### D1 — UI

- CTA `Ampliar` en `ViewActionBar`, después de Generar.
- Diálogo propio o el de Generar en modo ampliar: **diálogo
  propio** para no mezclar las dos reglas de choque.
- Preview: `created`, `skipped`, muestra de códigos nuevos
  (hasta 8).
- Confirmar deshabilitado si preview `created = 0`.
- Tras persistir: refrescar ServerTable (R-FE-10).
- i18n es/en/ca. Form kit + `form-layout-polish`.
- Alternativa un solo CTA con modo: descartada (Luis:
  segundo CTA).

### D2 — Rutas y authz

Prefijo `/admin` + `stocks` + `module:stocks`.
`expand` y `expand/preview` **antes** de `{bin}`.

| Método | URI | Nombre |
|---|---|---|
| POST | `/admin/stocks/stores/{store}/zones/{zone}/bins/expand/preview` | `stocks.stores.zones.bins.expand.preview` |
| POST | `/admin/stocks/stores/{store}/zones/{zone}/bins/expand` | `stocks.stores.zones.bins.expand` |

- Policy: `StoreBin::create` sobre la zona.
- Persist reexpande; no confía en la preview.

### D3 — Action ExpandStoreBins

- Reutilizar `StoreBinRangeExpander` (mismas formas y
  tope 2000 sobre códigos expandidos, no solo nuevos).
- Transacción; lock store; mapa on.
- `existingCodes` withTrashed, igual que Generar.
- Insertar solo códigos no existentes, Active, Auditable.
- Si `created = 0` → error de validación; nada persistido.
- Unique race: bajo el lock se recalcula skipped/created;
  si un insert choca unique, rollback y error de choque
  (igual que Generar). Si tras recalcular queda 0, error.
- Generar no se toca.

### D4 — Tope 2000

- Continuidad de la 4. Aplica al tamaño expandido de la
  tanda, no al recuento de nuevos.
- Alternativa tope solo sobre nuevos: descartada (un
  rango enorme con casi todo existente seguiría siendo
  caro de expandir).

## Risks / Trade-offs

- [Preview y persist divergen] → persist reexpande y
  refiltra bajo lock.
- [Usuario usa Ampliar en zona vacía] → crea todos, como
  Generar sin choque; válido.
- [Usuario usa Generar para alargar] → sigue abortando;
  Ampliar es el CTA correcto.

## Migration Plan

- Sin migración. Rollback = revertir código y rutas.
- Sin `migrate:fresh`.

## Open Questions

Ninguna. Preview y tope 2000 quedan cerrados por
continuidad de la 4 (brief).
