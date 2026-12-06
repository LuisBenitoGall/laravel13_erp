# Design

## Context

Capa 0 archivada: `ProductPrice` sin moneda; panel sin tarjeta ni
addon. `Company::defaultCurrency()` y Currency `symbol`/`code` listos.
Skill `form-layout-polish` ya documenta `text-right` en importes.
See proposal — Why.

## Goals / Non-Goals

**Goals:** chrome ficha; input group moneda; `currency_id` nullable;
layout compacto + `text-right`.

**Non-Goals:** bloquear save sin moneda; selector multi-moneda;
`pricing_mode`; rediseñar currencies company.

## Decisions

### D1 — `currency_id` nullable en `product_prices`

- FK `currencies.id` nullable, `nullOnDelete`.
- `RecordProductPrice`: resuelve
  `CurrentCompany` → `Company::defaultCurrency()?->id` y lo escribe en
  la nueva fila (null si no hay).
- No aceptar `currency_id` del request (evita spoof); siempre server-side.
- Histórico Inertia: incluir `currency: { id, code, symbol } | null`.

### D2 — Prop de UI `default_currency`

- En Edit / `ProductPriceInertiaData`:  
  `default_currency: { id, code, symbol } | null` desde
  company de sesión (no hace falta share global `tenant` en este change).
- Addon: preferir `symbol` si no vacío; si no, `code`; si null company
  default → addon vacío.

### D3 — Form kit: InputGroup + NumberInput

- Nuevo `Components/Form/InputGroup` (wrapper flex: control + addon
  derecho borde compartido), exportado en Form index. Reutilizable.
- `NumberInput`: añadir `text-right` por defecto (skill; usos actuales
  son importes/coef — aceptable). Override `className` si hiciera falta.
- Panel: cada Field de importe envuelve `InputGroup` + `NumberInput` +
  addon; ancho del grupo `max-w-xs` (o `sm`).

### D4 — Chrome panel

- Mismo patrón Unidades:  
  `form` → `rounded-xl border border-slate-200 bg-white p-6 space-y-4`  
  + `h2` precios + `p` ayuda i18n.
- Aviso sin moneda: texto bajo los Fields (clase tipo error/amber
  ayuda), clave i18n; no `422` por falta de moneda.

### D5 — Layout campos

- No `md:grid-cols-2` a ancho página para importes.
- Columna única apilada o fila compacta dentro de `max-w-xl` del bloque
  de form; cada control `max-w-xs`.

### D6 — Tests / docs

- Feature: save con default → `currency_id` set; sin default → null;
  Edit prop `default_currency`; source InputGroup / text-right /
  chrome class.
- Catalog.md: nota moneda en versiones + UI.

## Risks / Trade-offs

- [NumberInput text-right global] → mitiga: solo numéricos de negocio;
  className puede anular.
- [Currency borrada] → nullOnDelete; histórico sin símbolo.
- [Aviso vs bloqueo] → Luis: no forzar; setup company aparte.

## Migration Plan

Add column + backfill null. Rollback drop column + revert UI.

## Open Questions

Ninguna bloqueante.
