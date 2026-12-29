# Design

## Context

Ver proposal.md — Why. Brief:
`docs/prompts/c2026-12-24-inventory-stock-inventory.md`.
Kardex persistible archivado. Mapa usable. Almacén:
Edit con tabs General | Zonas. Sin Show.

E2E §4: **N/A**.

Boost MCP no disponible: se reutilizan Store, Stock,
ServerTable y RecordEditLayout.

## Goals / Non-Goals

**Goals:**

- Consulta de existencias (Inventario + almacén).
- Candado de celda con stock.
- Rename UI celda / Cel·la / Bin.

**Non-Goals:**

- Histórico, alta, traspaso `x`, StockTotal, lotes.

## Decisions

### D1 — Functionality y rutas

- Slug **`inventory`**, Module `stocks`, label
  Inventario / Inventory / Inventari.
- URIs `/admin/stocks/inventory` Index,
  `/admin/stocks/inventory/{product}/{store}` detalle.
- R-URL-01. Alternativa slug `existencias`: descartada
  (slug inglés). Alternativa reutilizar `stores`:
  descartada (Luis: Functionality propia).

### D2 — Permisos

- 5 permisos auto. Este corte usa `view` y `viewAny`.
- Manager: sync automático de Functionalities del
  Module. Guest: solo `inventory.view` (Luis).
- Tab Existencias del Edit: `stores.viewAny` (detalle
  del almacén). Listado de celdas: permisos actuales
  de bins.
- Alternativa guest con `viewAny`: descartada (Luis:
  solo Index).

### D3 — Cálculo de saldos

- Producto+almacén: `result` de la última línea
  (`id` desc), como oleada 6.
- Producto+almacén+celda: suma con signo de `qty`
  (`s`/`y` suman, `r` resta). Sin segundo `result`
  persistido.
- Columna del listado de celdas: suma de esos saldos
  de producto en esa celda.
- Unidad del Index: `unit_id` de la última línea.
- Alternativa StockTotal ya: descartada (oleada 8).

### D4 — UI

- Index ServerTable. Detalle: página Show de solo
  lectura (celdas o saldo).
- Edit almacén: tercer tab Existencias (ServerTable).
- Sin mapa: Existencias = producto + cantidad, sin
  celda (10; no debatido; el saco no tiene celdas).
- Listados ocultan cero; el mapa muestra celdas
  vacías con 0.

### D5 — Candado Inactive

- `UpdateStoreBinStatus` rechaza Inactive si la
  cantidad de la celda ≠ 0 (incluye negativo).
- Alternativa solo aviso: descartada (Luis: no se
  puede desactivar).

### D6 — i18n

- ES Celda/Celdas. CA Cel·la/Cel·les. EN Bin/Bins.
- Claves i18n pueden seguir `hueco_*`; cambia el
  texto. Interno `StoreBin` intacto.
- Alternativa preguntar grafía CA: cerrada aquí
  (Cel·la, norma IEC).

## Risks / Trade-offs

- [Suma de líneas vs result] → almacén usa result;
  celda suma líneas; tests de cuadre.
- [Guest Index sin detalle] → Policy `view` vs
  `viewAny`.

## Migration Plan

- Sin migración de esquema. Seeder Functionality +
  menú. Rollback = quitar Functionality y UI.
- Sin `migrate:fresh`.

## Open Questions

Ninguna. Slug, CA, tab sin mapa y permisos quedan
cerrados en D1–D6. Luis revisa antes de apply.
