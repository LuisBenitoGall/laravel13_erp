# Design

## Context

Tab Unidades (`ProductUnitsPanel`) ya sync via `PUT …/units` con adopción,
base, coef, preferida, MOQ e incremento. `unit_options` trae todas las
Active; el fallo es de layout (catálogo inline al final + scroll corto).
See proposal.md — Why. Contrato backend intacto
(`SyncProductUnits`, `ProductSaleUnit`).

## Goals / Non-Goals

**Goals:**
- Orden cognitivo: conjunto → base/preferida/coef → cantidades.
- Modal draft + un solo Guardar de tab.
- Empty state legible con fallback a Unit default global.
- Auto-primera y vaciado limpio en cliente.

**Non-Goals:**
- Nuevos endpoints / migraciones / cambios de Action.
- CRUD Admin `is_default`.
- Cambiar semántica de pivote o resolve de venta.

## Decisions

### D1 — CTA + Dialog modal (draft)

- CTA en cabecera del maestro (p. ej. `gestionar_unidades_producto`).
- Modal = `Dialog` shadcn ya usado en Catalog/Admin; checklist filtrable
  de `unitOptions` (+ vinculadas). «Aplicar» solo muta `unit_ids` /
  factors / base / preferida del `useForm`; no hace PUT.
- Alternativa descartada: multi-select remoto / endpoint parcial
  (contrario a R-FE-03 y al brief).

### D2 — Panel solo adoptadas

- Quitar el `<ul max-h-80>` del catálogo completo.
- Lista/cards de `form.data.unit_ids` con coef (si ≠ base).
- Selects base/preferida siguen con `adoptedOptions`.
- Orden sugerido: CTA + resumen/chips → base → preferida → lista
  adoptadas con coef → avisos.

### D3 — Empty state usa `resolved_sale_unit`

- Con 0 adoptadas: deshabilitar base/preferida; banner i18n con la
  Unit de `resolved_sale_unit` (ya es preferida → `Unit.is_default` vía
  `ProductSaleUnit::resolve`). Si null, mensaje genérico de falta de
  default global (sin inventar Unit).
- Alternativa descartada: query extra solo para el empty state.

### D4 — Auto-primera y vaciar

- Al pasar de 0→1 adoptada (modal Aplicar o equivalente): set
  `base_unit_id` = `default_unit_id` = esa id; factor de esa = omitido
  (es base).
- Al pasar a 0: limpiar base, preferida y `factors`.
- Si se quitan unidades que eran base/preferida y quedan ≥1: misma
  heurística actual del panel (`pickOrEmpty` / 1 restante auto).

### D5 — Copy i18n (10)

Claves nuevas en es/en/ca (castellano snake_case): CTA, título modal,
aplicar/cancelar, empty state con interpolación `{unit}`, ayuda corta
si hace falta. Copy literal lo fija implementación con criterio 10:
claro y sin jerga técnica (`is_default`).

### D6 — Tests

- Source/Feature: presencia CTA, modal, ausencia del listado completo
  inline (`max-h-80` del catálogo), empty-state key o testid.
- No re-probar sync pivote (ya cubierto). R-TEN-05 N/A (sin mutación
  nueva).

## Risks / Trade-offs

- [Draft no guardado] → usuario cierra tab sin Guardar; mitiga copy
  habitual del form + preserveScroll al PUT.
- [Modal con 31 ítems] → búsqueda local en el modal (mismo patrón
  Select filter).
- [resolved_sale_unit null sin default global] → banner ámbar; no
  inventar slug.

## Migration Plan

Solo front + i18n + docs. Sin migrate. Rollback = revert del panel.

## Open Questions

Ninguna bloqueante.
