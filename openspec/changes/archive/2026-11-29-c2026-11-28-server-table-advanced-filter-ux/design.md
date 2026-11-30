# Design

## Context

Ver proposal.md — Why. Kit ya en producción tras
`c2026-11-27-server-table-advanced-filter-presets`: modal `max-w-lg`,
Selects `eq`, sin chips/badge. `Form/MultiSelect` y `TableBuilder` `in`
existen. Products `filterUsing` category/tag asume un id escalar.

## Goals / Non-Goals

**Goals:**
- Ancho modal acordado; multi-`in` en dropdowns Products; chips + badge
  en kit; docs; tests mínimos.

**Non-Goals:**
- Reabrir change archivado; chips de cabecera; otros Indexes; look pill
  del proyecto de referencia; rediseñar presets.

## Decisions

### D1 — Ancho del modal

- Utilidad de proyecto **`modal-lg`** en `resources/css/app.css`
  (`max-width: min(92vw, 72rem)`). No existe en Tailwind stock (nombre
  inspirado en Bootstrap `modal-lg`).
- `DialogContent` del kit: `className="max-w-none modal-lg"` — el
  `max-w-none` es obligatorio para anular el `max-w-lg` por defecto del
  Dialog (twMerge no sustituye bien `max-w-lg` con solo la utilidad
  custom). Canon para futuros modales de filtros avanzados.

### D2 — Chips + badge viven en `ServerTable`

- Cuando hay `advancedFilters` activos y el Index pasa
  `advancedFilterChips` (mapa field → label i18n + formateo de valor
  opcional) y callback de cambio (p. ej. `onAdvancedFiltersChange`):
  - Badge en el botón «Filtros avanzados» = nº de filtros avanzados
    activos (`isActiveTableFilter`).
  - Franja entre toolbar y grid: «Filtrado por:» + chips
    `label: valor(es)` + ×.
- × → Index recibe lista sin ese `field` (o `undefined` si queda
  vacía según contrato actual del canal).
- Sin `advancedFilterChips` / sin activos → sin franja; sin badge.
- Estilo: chips del design system (borde suave, no `rounded-full`
  exagerado del proyecto ajeno).
- **Alternativa rechazada:** solo en Products Index — rompería el kit
  reutilizable del brief.

### D3 — Multi-select → `type: 'in'` + array

- Products: tipo, estado, familia, categorías, etiquetas →
  `MultiSelect` + `upsertFilter(..., 'in', string[])`.
- Nombre sigue `like` texto.
- `isActiveTableFilter`: `[]` inactivo.
- Presets: el JSON ya guarda `filters[]`; arrays son válidos; sin
  cambio de entidad.

### D4 — Backend Products `in`

- `family_id` / `type` / `status`: default `whereIn` del TableBuilder
  basta si value es array.
- `category_id` / `tag_id`: ampliar `filterUsing` a lista (cast ints);
  `whereHas` con `whereIn` en el pivote (OR dentro del campo).
- Feature test: varios category/tag/family ids.

### D5 — Docs

- Actualizar `frontend.md` §3.7 + catálogo: ancho, chips/badge,
  multi/`in` en consumidor.

## Risks / Trade-offs

- [Valores legibles en chips] ids numéricos crudos → Mitigation: Index
  pasa `formatValue` vía meta (lookup options).
- [Presets antiguos `eq` escalar] → Mitigation: modal/upsert tolera
  escalar al hidratar (normalizar a array de 1) o ignorar shape viejo
  en load; 20 elige la mínima.
- [JSON query string largo con muchos ids] → Mitigation: tope UX
  práctico del MultiSelect; sin cambio de protocolo.

## Migration Plan

1. Helpers + BE `in` Products + tests.
2. Modal ancho + MultiSelect Products.
3. ServerTable chips/badge + cableado Index.
4. Docs + Pint/PHPStan/suite filtrada.

Rollback: revert FE props opt-in; handlers siguen aceptando escalar
si se mantiene cast `(array)`.

## Open Questions

Ninguna bloqueante.
