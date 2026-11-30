# Proposal

## Why

El kit de filtros avanzados ya está en uso en Products, pero el modal es
estrecho, los dropdowns solo admiten un valor y, tras Aplicar, no hay
feedback visible de qué filtros avanzados están activos (salvo reabrir
el modal).

## What Changes

- Modal más ancho (utilidad de proyecto `modal-lg` ≈ 92vw / hasta 72rem).
- Multi-select en dropdowns del modal Products (tipo, estado, familia,
  categorías, etiquetas) vía `Form/MultiSelect` + canal `filter` tipo
  `in`.
- Franja «Filtrado por:» con chips dismissibles (solo avanzados) entre
  toolbar y tabla; badge numérico en «Filtros avanzados».
- Docs `frontend.md` / catálogo alineados.
- Products como consumidor de referencia; kit genérico reutilizable.

## Capabilities

### New Capabilities

_(ninguna — polish sobre el kit existente)_

### Modified Capabilities

- `server-table-reference`: ancho modal, chips/badge del kit, contrato
  documentado.
- `catalogue-products`: Index Products con multi-select en el modal y
  filtros `in` en table.

## Impact

- FE: `AdvancedSearchModal`, `ServerTable` (chips + badge), Products
  Index, helpers `tableFilters` (arrays vacíos).
- BE: handlers Products table para `in` en family/category/tag/type/
  status si hoy asumen escalar.
- Docs: `frontend.md`. Presets: solo adaptar payload multi si hace
  falta. E2E §4: **N/A**.
