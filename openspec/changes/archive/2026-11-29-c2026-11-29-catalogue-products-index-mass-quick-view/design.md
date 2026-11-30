# Design

## Context

Ver proposal.md — Why. Piloto: `Admin/CompanyUsers/Index` (massActions,
toggle status fila, delete, `UserQuickViewPanel` + `GET .../quick`).
Products: Index con filtros avanzados; rowActions Edit+Delete; status
solo vía Edit; featured solo en tab Imágenes; soft delete unitario ya
existe (`DeleteProduct`).

## Goals / Non-Goals

**Goals:**
- Paridad Index: masivas + fila status/delete + quick view mínimo.
- Authz `catalogue.*` + tenant; tests.

**Non-Goals:**
- Galería/docs en el panel; otros Indexes; rediseño filtros; cambiar
  contrato genérico de ServerTable.

## Decisions

### D1 — Rutas JSON (antes de `{product}` donde aplique)

En `routes/domains/catalog.php` (grupo products):

| Método | Ruta | Uso |
|---|---|---|
| `PATCH` | `products/{product}/status` | Toggle fila `{ status: active\|inactive }` |
| `POST` | `products/bulk-status` | `{ ids: int[], status: active\|inactive }` |
| `POST` | `products/bulk-delete` | `{ ids: int[] }` soft delete |
| `GET` | `products/{product}/quick` | Payload panel |

Registrar `bulk-*` **antes** de rutas `{product}` para no capturarlas.
`ids`: required, min 1, max 100, distinct, exist products.

### D2 — Actions

- `UpdateProductStatus` (fila; reutilizable desde bulk).
- `BulkUpdateProductStatus` / `BulkDeleteProducts`: transacción; por cada
  id authorize `update`/`delete` + scope company; reutilizar
  `DeleteProduct` / status update.
- **Alternativa rechazada:** un solo endpoint “bulk” polimórfico — peor
  que el espejo Users (bulk-status + bulk-detach).

### D3 — Status payload = enum string

Product usa `ProductStatus` (`active`|`inactive`), no bool de User.
Fila y bulk envían `status: 'active'|'inactive'`. El toggle FE mapea
checked → enum.

### D4 — Quick view

- `ProductQuickViewData` (o Support): product + `family` name|null +
  categories/tags names + `featured_url` (ruta `products.images.file` de
  la imagen `featured`, o null) + `can_edit`.
- FE: `ProductQuickViewPanel` (Sheet derecho, `modal={false}`, solo X;
  patrón Users). Disparador en columna `name` (formatter tipo
  `nameQuickViewFormatter`).
- Placeholder si `featured_url` null.
- Extensión futura = ampliar payload/panel en changes posteriores.

### D5 — Index FE

- `massActions`: activate / deactivate / delete (confirms como Users).
- `rowActions` con `useCallback`: toggle status (`patchJson`), edit,
  delete.
- Estado quick + `getJson` al abrir; refresh tabla tras bulk/status/
  delete (`tableKey`).

### D6 — Docs

- Fila en `frontend.md` catálogo para `ProductQuickViewPanel` si es
  componente en `Components/` (si vive solo bajo Pages/Catalog, documentar
  en ficha Catalog / templates; preferir `Components/Catalog/` o
  `Components/Products/` reutilizable — 20 sigue convención de Users en
  `Components/Users`).

## Risks / Trade-offs

- [Bulk parcial si un id falla] → Mitigation: fail-fast en transacción
  (como Users) o documentar all-or-nothing en Action.
- [URL featured auth] → Mitigation: misma ruta file autenticada que Edit.
- [rowActions recrea Tabulator] → Mitigation: `useCallback` (patrón
  Users).

## Migration Plan

1. Actions/Requests/rutas + Pest.
2. Quick endpoint + panel + Index wire.
3. Docs + Pint/PHPStan.

Rollback: quitar rutas/UI opt-in; destroy unitario intacto.

## Open Questions

Ninguna bloqueante.
