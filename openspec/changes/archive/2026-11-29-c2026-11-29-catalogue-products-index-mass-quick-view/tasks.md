# Tasks

> Sin entidad BD nueva. E2E §4: N/A. R-TEN-05 en bulk/status/quick.
> V-01..V-20 entidad nueva: N/A. Referencia: Company Users bulk + quick.

## 1. Backend status fila + bulk

- [x] 1.1 Action `UpdateProductStatus` + `PATCH products/{product}/status`
      (`active`|`inactive`) + FormRequest; Policy `update`. Verificar
      Feature toggle y 403/tenant.
- [x] 1.2 Actions `BulkUpdateProductStatus` + `BulkDeleteProducts` +
      Requests (`ids` max 100) + rutas `POST products/bulk-status` y
      `bulk-delete` (antes de `{product}`). Verificar Feature activar/
      desactivar/eliminar masivo y R-TEN-05.

## 2. Backend + FE vista rápida

- [x] 2.1 `GET products/{product}/quick` + builder payload (nombre,
      featured_url, family, categories, tags, can_edit). Verificar
      Feature JSON + placeholder null featured + 403 ajeno.
- [x] 2.2 Componente `ProductQuickViewPanel` (Sheet patrón Users) +
      formatter icono en nombre; i18n. Verificar source/UI.

## 3. Index Products cableado

- [x] 3.1 `massActions` Eliminar/Activar/Desactivar + confirms; refresh
      tabla. Verificar source alineado a Company Users.
- [x] 3.2 `rowActions` con `useCallback`: toggle status (`patchJson`),
      Edit, Delete confirm. Verificar toggle/delete fila.
- [x] 3.3 Wire quick view state + `editHref` condicional. Verificar flujo
      abrir panel → Editar.

## 4. Docs + verificación

- [x] 4.1 Catálogo `frontend.md` (o ficha Catalog) con panel quick view
      Products. Verificar texto.
- [x] 4.2 Suite filtrada del change verde + Pint dirty + PHPStan en
      verde.

## Workflow follow-up

- `/opsx:apply` → **25-architecture-review** → 30-testing → `/opsx-archive`.
- E2E 40: no aplica.
